<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Sibeffect\SpencerTaxi\Filament\ManageTaxiFares;
use Sibeffect\SpencerTaxi\Models\TaxiFare;
use Sibeffect\SpencerTaxi\Services\FareCalculator;
use Sibeffect\SpencerTaxi\Tests\Fixtures\User;

use function Pest\Laravel\actingAs;

function price(string $departure, int $distance = 20000, int $duration = 1800): array
{
    return app(FareCalculator::class)->calculate(TaxiFare::current(), $distance, $duration, CarbonImmutable::parse($departure, 'America/Martinique'));
}

function user(bool $isAdmin): User
{
    $user = new User;
    $user->forceFill(['name' => 'Jane', 'email' => fake()->unique()->safeEmail(), 'password' => 'password', 'is_admin' => $isAdmin, 'is_active' => true])->save();

    return $user;
}

it('calculates the price', function (string $departure, string $total) {
    expect(price($departure)['total'])->toBe($total);
})->with([
    'day' => ['2026-03-02 14:00', '53.59'],
    'night' => ['2026-03-02 22:00', '71.19'],
    'across midnight' => ['2026-03-02 23:50', '71.19'],
    'day, then night' => ['2026-03-02 18:50', '65.32'],
    'night, then day' => ['2026-03-02 06:45', '62.39'],
    'last minute before the day' => ['2026-03-02 07:00', '53.59'],
    'Sunday' => ['2026-03-01 14:00', '71.19'],
    'public holiday' => ['2026-05-22 14:00', '71.19'],
    'Easter Monday' => ['2026-04-06 14:00', '71.19'],
    'Ascension' => ['2026-05-14 14:00', '71.19'],
    'Whit Monday' => ['2026-05-25 14:00', '71.19'],
]);

it('applies the minimum fare', function () {
    expect(price('2026-03-02 14:00', 1000, 120))->toMatchArray(['total' => '8.00', 'minimum_applied' => true]);
});

it('returns the estimate with the saved fares', function () {
    TaxiFare::current()->fill(['pickup_fee' => '3', 'day_price_per_km' => '2'])->save();

    $this->getJson('/spencer-taxi/estimate?'.http_build_query(['distance' => 10000, 'duration' => 900, 'departure' => '2026-03-02 14:00']))
        ->assertOk()
        ->assertJsonPath('total', "23,00\u{A0}€")
        ->assertJsonPath('lines.1.label', "Tarif jour : 10,00 km × 2,00\u{A0}€")
        ->assertJsonCount(2, 'lines');
});

it('refuses invalid routes', function (array $data) {
    $this->getJson('/spencer-taxi/estimate?'.http_build_query([...['distance' => 10000, 'duration' => 900, 'departure' => '2026-03-02 14:00'], ...$data]))
        ->assertUnprocessable();
})->with([[['distance' => 0]], [['distance' => 'far']], [['duration' => 0]], [['duration' => 999999]], [['departure' => 'tomorrow']]]);

it('lets administrators change the fares', function () {
    actingAs(user(isAdmin: true));
    $this->get(ManageTaxiFares::getUrl())->assertOk()->assertSeeInOrder(['Gestion', 'Tarifs taxi']);

    Livewire::test(ManageTaxiFares::class)
        ->assertSchemaStateSet(['pickup_fee' => '3.99', 'night_starts_at' => '19:00'])
        ->fillForm(['pickup_fee' => '3.50', 'day_price_per_km' => '2.4'])
        ->call('save')->assertHasNoFormErrors();
    Livewire::test(ManageTaxiFares::class)->fillForm(['minimum_fare' => '7'])->call('save');

    $fare = TaxiFare::query()->sole();
    expect([$fare->pickup_fee, $fare->day_price_per_km, $fare->minimum_fare])->toBe(['3.50', '2.40', '7.00']);
});

it('refuses invalid fares', function () {
    actingAs(user(isAdmin: true));

    Livewire::test(ManageTaxiFares::class)
        ->fillForm(['pickup_fee' => '-1', 'minimum_fare' => '', 'day_price_per_km' => '1.234', 'night_price_per_km' => 'free', 'night_starts_at' => '06:00'])
        ->call('save')
        ->assertHasFormErrors(['pickup_fee', 'minimum_fare', 'day_price_per_km', 'night_price_per_km', 'night_starts_at']);

    expect(TaxiFare::query()->exists())->toBeFalse();
});

it('hides the fares from the other users', function () {
    actingAs(user(isAdmin: false));

    $this->get(ManageTaxiFares::getUrl())->assertForbidden();
});

it('uses the pickup fee and the minimum of the departure time', function (string $departure, int $distance, string $pickup, string $total) {
    TaxiFare::current()->fill(['night_pickup_fee' => '5', 'night_minimum_fare' => '12'])->save();

    expect(price($departure, $distance))->toMatchArray(['pickup' => $pickup, 'total' => $total]);
})->with([
    'day' => ['2026-03-02 14:00', 20000, '3.99', '53.59'],
    'night' => ['2026-03-02 22:00', 20000, '5.00', '72.20'],
    'Sunday' => ['2026-03-01 14:00', 20000, '5.00', '72.20'],
    'day, then night' => ['2026-03-02 18:50', 20000, '3.99', '65.32'],
    'day minimum' => ['2026-03-02 14:00', 1000, '3.99', '8.00'],
    'night minimum' => ['2026-03-02 22:00', 1000, '5.00', '12.00'],
]);

it('keeps the fares already saved when the night fees are added', function () {
    $migration = require __DIR__.'/../database/migrations/2026_12_29_000002_add_night_fees_to_taxi_fares_table.php';
    $migration->down();
    DB::table('taxi_fares')->insert([
        'pickup_fee' => '3.50', 'minimum_fare' => '7', 'day_price_per_km' => '2', 'night_price_per_km' => '3', 'night_starts_at' => '20:00', 'night_ends_at' => '06:00',
    ]);
    $migration->up();

    expect(TaxiFare::current())->night_pickup_fee->toBe('3.50')->night_minimum_fare->toBe('7.00')->night_starts_at->toBe('20:00');
});
