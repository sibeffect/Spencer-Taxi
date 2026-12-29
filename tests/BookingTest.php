<?php

use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Sibeffect\SpencerCore\Facades\CompanySettings;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Enums\PaymentMethod;
use Sibeffect\SpencerTaxi\Filament\Bookings\BookingResource;
use Sibeffect\SpencerTaxi\Filament\Bookings\ManageBookings;
use Sibeffect\SpencerTaxi\Filament\ManageTaxiFares;
use Sibeffect\SpencerTaxi\Mail\BookingMail;
use Sibeffect\SpencerTaxi\Models\Booking;
use Sibeffect\SpencerTaxi\Models\TaxiFare;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

function book(array $data = []): TestResponse
{
    return postJson('/spencer-taxi/bookings', [
        'submission' => '3f0f7f0c-0a4e-4c6e-9d6f-0a6f5b1c2d3e',
        'first_name' => 'Marie-Ève', 'last_name' => 'D’Alméida', 'email' => 'marie@example.com', 'phone' => '+596 696 12 34 56',
        'notes' => 'Vol <b>AF842</b>',
        'start_label' => 'La Galleria, Le Lamentin', 'start_place_id' => 'place-A', 'end_label' => 'Saint-Pierre', 'end_place_id' => 'place-B',
        'departure' => '2026-03-02 14:00', 'distance' => 20000, 'duration' => 1800, 'expected_price' => '53.59',
        ...$data,
    ]);
}

function fakeGoogle(int $distance = 20000): array
{
    config()->set('spencer-taxi.google.server_key', 'private-google-key');

    return [
        'routes.googleapis.com/*' => Http::response(['routes' => [['distanceMeters' => $distance, 'duration' => '1800s']]]),
        'places.googleapis.com/v1/places/place-A*' => Http::response(['formattedAddress' => '97232 Le Lamentin', 'displayName' => ['text' => 'La Galleria']]),
        'places.googleapis.com/v1/places/place-B*' => Http::response(['formattedAddress' => 'Saint-Pierre, Martinique', 'displayName' => ['text' => 'Saint-Pierre']]),
    ];
}

/**
 * Enables online payment. $session changes what Stripe says of the payment.
 */
function fakeStripe(object $session): void
{
    config()->set('spencer-taxi.stripe.secret', 'sk_test_private');
    TaxiFare::current()->fill(['online_payment' => true])->save();

    Http::fake([
        ...fakeGoogle(),
        'api.stripe.com/v1/checkout/sessions' => fn () => Http::response(['id' => 'cs_1', 'url' => 'https://checkout.stripe.com/c/cs_1']),
        'api.stripe.com/v1/checkout/sessions/cs_1' => fn () => Http::response((array) $session),
    ]);
}

function stripeSession(): object
{
    return (object) ['id' => 'cs_1', 'url' => 'https://checkout.stripe.com/c/cs_1', 'status' => 'open', 'payment_status' => 'unpaid', 'amount_total' => 5359, 'currency' => 'eur'];
}

beforeEach(function () {
    Http::preventStrayRequests();
    Mail::fake();
    // Monday, 10:00 in Martinique.
    $this->travelTo(new DateTimeImmutable('2026-03-02 14:00 UTC'));
    config()->set('mail.from.address', 'taxi@example.com');
});

it('confirms a ride paid to the driver', function () {
    $response = book()->assertOk();
    $booking = Booking::query()->sole();

    expect($response->json('url'))->toBe($booking->url())
        ->and($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->payment_method)->toBe(PaymentMethod::OnSite)
        ->and($booking->price)->toBe('53.59')
        ->and($booking->is_route_verified)->toBeFalse()
        ->and($booking->departure_at->toDateTimeString())->toBe('2026-03-02 18:00:00')
        ->and($booking->formattedDeparture())->toBe('lundi 2 mars 2026 à 14:00');

    Mail::assertSent(BookingMail::class, 2);
    Mail::assertSent(BookingMail::class, fn (BookingMail $mail): bool => ! $mail->isForCompany && $mail->hasTo('marie@example.com'));
    Mail::assertSent(BookingMail::class, fn (BookingMail $mail): bool => $mail->isForCompany && $mail->hasTo('taxi@example.com') && $mail->hasReplyTo('marie@example.com'));

    get($booking->url())->assertOk()->assertSee('Votre course est confirmée')->assertSee('marie@example.com')->assertDontSee('Payer');
});

it('writes to the address of the company settings', function () {
    CompanySettings::set('email', 'chauffeur@example.com');
    book()->assertOk();

    Mail::assertSent(BookingMail::class, fn (BookingMail $mail): bool => $mail->hasTo('chauffeur@example.com'));
});

it('still tells the company when its settings cannot be read', function () {
    Exceptions::fake();
    Schema::drop('company_settings');
    book()->assertOk();

    Mail::assertSent(BookingMail::class, fn (BookingMail $mail): bool => $mail->hasTo('taxi@example.com'));
});

it('writes the emails', function () {
    book()->assertOk();
    $booking = Booking::query()->sole();

    (new BookingMail($booking, isForCompany: false))
        ->assertHasSubject("Votre course {$booking->reference()} est confirmée")
        ->assertSeeInHtml('lundi 2 mars 2026 à 14:00')->assertSeeInHtml($booking->url())->assertDontSeeInHtml('AF842');
    (new BookingMail($booking, isForCompany: true))
        ->assertSeeInHtml('+596 696 12 34 56')->assertSeeInHtml('Vol <b>AF842</b>')->assertSeeInHtml('n’a pas été vérifiée');
});

it('keeps the booking when the mail server is down', function () {
    Exceptions::fake();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('down'));

    book()->assertOk();

    get(Booking::query()->sole()->url())->assertOk()->assertSee('n’a pas pu être envoyé');
    Exceptions::assertReportedCount(2);
});

it('validates the customer', function (string $field, mixed $value) {
    book([$field => $value])->assertUnprocessable()->assertJsonValidationErrorFor($field);

    expect(Booking::query()->exists())->toBeFalse();
    Mail::assertNothingSent();
})->with([
    ['first_name', ''], ['last_name', null], ['email', ''], ['phone', ''],
    ['email', 'marie'], ['phone', '123'], ['phone', 'call me maybe'], ['first_name', 'https://spam.example'],
    ['start_label', 'Gagnez sur www.spam.example'], ['end_place_id', 'place-A'], ['end_place_id', '../x'],
    ['departure', '2026-03-02 09:00'], ['departure', '2028-01-01 09:00'], ['distance', 0], ['notes', str_repeat('a', 501)],
]);

it('books once when the form is sent twice', function () {
    $first = book()->json('url');

    expect(book()->json('url'))->toBe($first)->and(Booking::query()->count())->toBe(1);
    Mail::assertSent(BookingMail::class, 2);
});

it('checks the route with Google when it has a private key', function () {
    Http::fake(fakeGoogle());

    // A false distance and a false address.
    book(['distance' => 1000, 'start_label' => 'Paris', 'expected_price' => '8.00'])
        ->assertConflict()->assertJsonPath('estimate.price', '53.59');
    expect(Booking::query()->exists())->toBeFalse();

    book(['distance' => 1000, 'start_label' => 'Paris', 'expected_price' => '53.59'])->assertOk();
    $booking = Booking::query()->sole();

    expect($booking->distance)->toBe(20000)
        ->and($booking->start_label)->toBe('La Galleria, 97232 Le Lamentin')
        ->and($booking->end_label)->toBe('Saint-Pierre, Martinique')
        ->and($booking->is_route_verified)->toBeTrue();
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Goog-Api-Key', 'private-google-key')
        && ($request['departureTime'] ?? null) === '2026-03-02T18:00:00Z');
});

it('uses the lower price when the route is shorter than displayed', function () {
    Http::fake(fakeGoogle(distance: 10000));

    book()->assertOk();

    expect(Booking::query()->sole()->price)->toBe('28.79');
});

it('does not book when Google does not answer', function () {
    Exceptions::fake();
    config()->set('spencer-taxi.google.server_key', 'private-google-key');
    Http::fake(['*' => Http::response(['error' => 'x'], 403)]);

    book()->assertServiceUnavailable();

    expect(Booking::query()->exists())->toBeFalse();
});

it('confirms an online ride only after the payment', function () {
    fakeStripe($session = stripeSession());

    $url = book()->assertOk()->json('url');
    $booking = Booking::query()->sole();
    expect($url)->toBe(route('spencer-taxi.bookings.pay', $booking->token))
        ->and($booking->status)->toBe(BookingStatus::AwaitingPayment);

    get($url)->assertRedirect('https://checkout.stripe.com/c/cs_1');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && str_contains($request->url(), 'stripe')
        && $request->hasHeader('Authorization', 'Bearer sk_test_private')
        && data_get($request->data(), 'line_items.0.price_data.unit_amount') === 5359);

    get($booking->url())->assertSee('n’est pas encore payée')->assertSee('Payer');
    Mail::assertNothingSent();

    $session->status = 'complete';
    $session->payment_status = 'paid';
    get($booking->url())->assertSee('Votre course est confirmée')->assertSee('Payé en ligne');
    get($booking->url())->assertOk();

    expect($booking->refresh()->paid_at)->not->toBeNull();
    Mail::assertSent(BookingMail::class, 2);
});

it('never opens two payments for a booking', function () {
    fakeStripe($session = stripeSession());
    $url = book()->json('url');

    get($url)->assertRedirect('https://checkout.stripe.com/c/cs_1');
    get($url)->assertRedirect('https://checkout.stripe.com/c/cs_1');
    $session->payment_status = 'paid';
    get($url)->assertRedirect(Booking::query()->sole()->url());

    expect(Http::recorded(fn (Request $request): bool => $request->method() === 'POST' && str_contains($request->url(), 'stripe')))->toHaveCount(1);
});

it('confirms with the webhook, after asking Stripe', function () {
    fakeStripe($session = stripeSession());
    get(book()->json('url'));
    $event = ['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_1', 'payment_status' => 'paid']]];

    // A forged event changes nothing.
    postJson('/spencer-taxi/stripe/webhook', $event)->assertOk();
    expect(Booking::query()->sole()->status)->toBe(BookingStatus::AwaitingPayment);

    $session->payment_status = 'paid';
    postJson('/spencer-taxi/stripe/webhook', $event)->assertOk();
    postJson('/spencer-taxi/stripe/webhook', $event)->assertOk();
    expect(Booking::query()->sole()->status)->toBe(BookingStatus::Confirmed);
    Mail::assertSent(BookingMail::class, 2);

    postJson('/spencer-taxi/stripe/webhook', ['data' => ['object' => ['id' => 'unknown']]])->assertOk();
});

it('refuses a payment of another amount', function () {
    fakeStripe($session = stripeSession());
    get(book()->json('url'));
    $session->payment_status = 'paid';
    $session->amount_total = 100;

    get(Booking::query()->sole()->url())->assertSee('n’est pas encore payée');
});

it('lets the customer try again when Stripe does not answer', function () {
    Exceptions::fake();
    fakeStripe(stripeSession());
    $url = book()->json('url');
    Http::swap(new Factory);
    Http::fake(['*' => Http::response('', 500)]);
    $booking = Booking::query()->sole();

    get($url)->assertRedirect($booking->url());
    get($booking->url())->assertSee('La page de paiement ne répond pas')->assertSee('Payer');
});

it('does not take a payment after the departure', function () {
    fakeStripe(stripeSession());
    $url = book()->json('url');
    $this->travel(1)->days();

    get($url)->assertRedirect(Booking::query()->sole()->url());
    get(Booking::query()->sole()->url())->assertSee('ne peut plus être payée');
});

it('only enables online payment with its keys', function () {
    actingAs(user(isAdmin: true));

    Livewire::test(ManageTaxiFares::class)->fillForm(['online_payment' => true])->call('save')->assertHasFormErrors(['online_payment']);
    expect(Blade::render('<x-spencer-taxi::route-calculator />'))->toContain('Commander la course');

    config()->set(['spencer-taxi.stripe.secret' => 'sk_test_private', 'spencer-taxi.google.server_key' => 'private-google-key']);
    Livewire::test(ManageTaxiFares::class)->fillForm(['online_payment' => true])->call('save')->assertHasNoFormErrors();
    expect(Blade::render('<x-spencer-taxi::route-calculator />'))->toContain('Commander et payer')->not->toContain('private');

    // A key is removed later: the ride is paid to the driver.
    config()->set('spencer-taxi.stripe.secret', null);
    expect(TaxiFare::current()->acceptsOnlinePayment())->toBeFalse();
});

it('shows the bookings to administrators only', function () {
    book()->assertOk();
    $booking = Booking::query()->sole();

    get(BookingResource::getUrl())->assertRedirect();
    actingAs(user(isAdmin: false));
    get(BookingResource::getUrl())->assertForbidden();

    actingAs(user(isAdmin: true));
    get(BookingResource::getUrl())->assertOk();
    Livewire::test(ManageBookings::class)
        ->assertCanSeeTableRecords([$booking])
        ->assertSee('lundi 2 mars 2026 à 14:00')
        ->mountAction(TestAction::make(ViewAction::class)->table($booking))
        ->assertMountedActionModalSee(['marie@example.com', 'non vérifiée']);

    $this->travel(1)->days();
    Livewire::test(ManageBookings::class)->assertCanNotSeeTableRecords([$booking])
        ->removeTableFilter('upcoming')->assertCanSeeTableRecords([$booking]);
});

it('hides the bookings behind an unguessable address', function () {
    get('/spencer-taxi/bookings/1')->assertNotFound();
    get('/spencer-taxi/bookings/'.Str::uuid())->assertNotFound();
});
