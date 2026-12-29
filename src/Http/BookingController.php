<?php

namespace Sibeffect\SpencerTaxi\Http;

use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Enums\PaymentMethod;
use Sibeffect\SpencerTaxi\Models\Booking;
use Sibeffect\SpencerTaxi\Models\TaxiFare;
use Sibeffect\SpencerTaxi\Services\BookingConfirmation;
use Sibeffect\SpencerTaxi\Services\FareCalculator;
use Sibeffect\SpencerTaxi\Services\GoogleRoutes;
use Sibeffect\SpencerTaxi\Services\StripeCheckout;
use Throwable;

class BookingController
{
    /** Leaves time to fill in the form when leaving now. */
    private const int PAST_TOLERANCE_IN_MINUTES = 15;

    public function store(Request $request, FareCalculator $calculator, GoogleRoutes $google, BookingConfirmation $confirmation): JsonResponse
    {
        $data = $this->validated($request);
        $existing = Booking::query()->firstWhere('submission', $data['submission']);

        if ($existing !== null) {
            return $this->next($existing);
        }

        $departure = CarbonImmutable::parse($data['departure'], config('spencer-taxi.timezone'));

        if ($departure->lt(now()->subMinutes(self::PAST_TOLERANCE_IN_MINUTES))) {
            throw ValidationException::withMessages(['departure' => 'Ce départ est déjà passé. Choisissez une autre heure.']);
        }

        $isVerified = $google->isConfigured();

        if ($isVerified) {
            try {
                $data = [
                    ...$data,
                    ...$google->route($data['start_place_id'], $data['end_place_id'], $departure),
                    'start_label' => $google->address($data['start_place_id']),
                    'end_label' => $google->address($data['end_place_id']),
                ];
            } catch (Throwable $exception) {
                report($exception);

                return response()->json(['message' => 'Le trajet n’a pas pu être vérifié. Réessayez dans un instant.'], 503);
            }
        }

        $fare = TaxiFare::current();
        $price = $calculator->calculate($fare, (int) $data['distance'], (int) $data['duration'], $departure);

        // The customer never pays more than the price that was displayed.
        if (BigDecimal::of($price['total'])->isGreaterThan($data['expected_price'])) {
            return response()->json([
                'message' => 'Le prix a changé. Vérifiez le nouveau prix, puis confirmez à nouveau.',
                'estimate' => EstimateController::present($fare, $price),
            ], 409);
        }

        $isOnline = $fare->acceptsOnlinePayment();

        $booking = Booking::query()->createOrFirst(['submission' => $data['submission']], [
            ...collect($data)->except(['submission', 'departure', 'expected_price'])->all(),
            'token' => (string) Str::uuid(),
            'status' => $isOnline ? BookingStatus::AwaitingPayment : BookingStatus::Confirmed,
            'payment_method' => $isOnline ? PaymentMethod::Online : PaymentMethod::OnSite,
            'departure_at' => $departure->setTimezone(config('app.timezone')),
            'is_route_verified' => $isVerified,
            'price' => $price['total'],
        ]);

        if ($booking->wasRecentlyCreated && ! $isOnline) {
            $confirmation->send($booking);
        }

        return $this->next($booking);
    }

    public function show(string $token, StripeCheckout $stripe): View
    {
        $booking = $this->find($token);
        $error = session('spencer-taxi-error');

        if ($booking->status === BookingStatus::AwaitingPayment && $booking->stripe_session_id !== null) {
            try {
                $stripe->synchronize($booking);
            } catch (Throwable $exception) {
                report($exception);
                $error = 'Le paiement n’a pas pu être vérifié. Actualisez la page dans un instant.';
            }
        }

        return view('spencer-taxi::booking', [
            'booking' => $booking,
            'error' => $error,
            'canPay' => $this->canPay($booking),
        ]);
    }

    public function pay(string $token, StripeCheckout $stripe): RedirectResponse
    {
        $booking = $this->find($token);

        if (! $this->canPay($booking)) {
            return redirect($booking->url());
        }

        try {
            return redirect()->away($stripe->paymentUrl($booking) ?? $booking->url());
        } catch (Throwable $exception) {
            report($exception);

            return redirect($booking->url())->with('spencer-taxi-error', 'La page de paiement ne répond pas. Réessayez dans un instant.');
        }
    }

    /**
     * Sent by Stripe when a customer has paid but has not come back to the
     * site. Only the identifier is used: the payment is checked with Stripe.
     */
    public function webhook(Request $request, StripeCheckout $stripe): JsonResponse
    {
        $id = $request->input('data.object.id');
        $booking = is_string($id) ? Booking::query()->firstWhere('stripe_session_id', $id) : null;

        if ($booking?->status === BookingStatus::AwaitingPayment) {
            // An error makes Stripe send the event again later.
            $stripe->synchronize($booking);
        }

        return response()->json(['received' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $name = ['required', 'string', 'max:80', "regex:/^[\pL\pM][\pL\pM '’-]*$/u"];
        // Displayed in the emails: no links.
        $label = ['required', 'string', 'max:255', 'not_regex:/:\/\/|www\./i'];
        $placeId = ['required', 'string', 'max:255', 'regex:/^[\w-]+$/'];

        return $request->validate([
            'submission' => ['required', 'uuid'],
            'first_name' => $name,
            'last_name' => $name,
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?(?:[\s.()-]*\d){8,15}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'start_label' => $label,
            'start_place_id' => $placeId,
            'end_label' => $label,
            'end_place_id' => [...$placeId, 'different:start_place_id'],
            'departure' => ['required', 'date_format:Y-m-d H:i', 'before:+1 year'],
            'distance' => ['required', 'integer', 'min:1', 'max:500000'],
            'duration' => ['required', 'integer', 'min:1', 'max:86400'],
            'expected_price' => ['required', 'decimal:2', 'max:99999'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'max' => 'Ce texte est trop long.',
            'first_name.regex' => 'Utilisez uniquement des lettres.',
            'last_name.regex' => 'Utilisez uniquement des lettres.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'phone.regex' => 'Ce numéro de téléphone n’est pas valide.',
            'departure.before' => 'Choisissez une date dans l’année à venir.',
            'end_place_id.different' => 'Le départ et la destination sont identiques.',
        ]);
    }

    /**
     * Where the browser goes: the payment, or the confirmation.
     */
    private function next(Booking $booking): JsonResponse
    {
        return response()->json([
            'url' => $this->canPay($booking) ? route('spencer-taxi.bookings.pay', $booking->token) : $booking->url(),
        ]);
    }

    private function canPay(Booking $booking): bool
    {
        return $booking->status === BookingStatus::AwaitingPayment
            && $booking->departure_at->gt(now()->subMinutes(self::PAST_TOLERANCE_IN_MINUTES));
    }

    private function find(string $token): Booking
    {
        return Booking::query()->where('token', $token)->firstOrFail();
    }
}
