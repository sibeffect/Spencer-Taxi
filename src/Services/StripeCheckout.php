<?php

namespace Sibeffect\SpencerTaxi\Services;

use Brick\Math\BigDecimal;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Models\Booking;

/**
 * The card is entered on the page of Stripe, never on the site.
 */
class StripeCheckout
{
    private const string URL = 'https://api.stripe.com/v1/checkout/sessions';

    public function __construct(private readonly BookingConfirmation $confirmation) {}

    public static function isConfigured(): bool
    {
        return filled(config('spencer-taxi.stripe.secret'));
    }

    /**
     * The payment page. The one already open is used again, so that a booking
     * cannot be paid twice. Null when it is already paid.
     */
    public function paymentUrl(Booking $booking): ?string
    {
        $previous = $booking->stripe_session_id === null ? null : $this->synchronize($booking);

        if ($booking->status === BookingStatus::Confirmed) {
            return null;
        }

        if (($previous['status'] ?? null) === 'open') {
            return $previous['url'];
        }

        $response = $this->http()
            // Two simultaneous requests get the same session.
            ->withHeaders(['Idempotency-Key' => "taxi-{$booking->token}-".($booking->stripe_session_id ?? 'first')])
            ->asForm()
            ->post(self::URL, [
                'mode' => 'payment',
                'locale' => 'fr',
                'customer_email' => $booking->email,
                'client_reference_id' => $booking->reference(),
                'success_url' => $booking->url(),
                'cancel_url' => $booking->url(),
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => $this->cents($booking),
                        'product_data' => ['name' => "Course de taxi {$booking->reference()}"],
                    ],
                ]],
            ]);

        if (! $response->successful() || ! is_string($response->json('id')) || ! is_string($response->json('url'))) {
            throw new RuntimeException("Stripe: HTTP {$response->status()}, {$response->json('error.code')} {$response->json('error.type')}.");
        }

        $booking->update(['stripe_session_id' => $response->json('id')]);

        return $response->json('url');
    }

    /**
     * Asks Stripe whether the booking is paid, and confirms it if so. Nothing
     * sent by the browser or in a webhook is trusted.
     *
     * @return array<string, mixed>
     */
    public function synchronize(Booking $booking): array
    {
        $response = $this->http()->get(self::URL.'/'.rawurlencode((string) $booking->stripe_session_id));

        if (! $response->successful()) {
            throw new RuntimeException("Stripe: HTTP {$response->status()}, {$response->json('error.code')}.");
        }

        if ($response->json('payment_status') === 'paid'
            && $response->json('amount_total') === $this->cents($booking)
            && $response->json('currency') === 'eur') {
            $this->confirmation->markAsPaid($booking);
        }

        return $response->json();
    }

    private function cents(Booking $booking): int
    {
        return BigDecimal::of($booking->price)->multipliedBy(100)->toInt();
    }

    private function http(): PendingRequest
    {
        return Http::withToken(config('spencer-taxi.stripe.secret'))->acceptJson()->timeout(15);
    }
}
