<?php

namespace Sibeffect\SpencerTaxi\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The fares of the company, in a single row.
 *
 * @property string $pickup_fee
 * @property string $minimum_fare
 * @property string $day_price_per_km
 * @property string $night_pickup_fee
 * @property string $night_minimum_fare
 * @property string $night_price_per_km
 * @property string $night_starts_at
 * @property string $night_ends_at
 * @property bool $online_payment
 */
class TaxiFare extends Model
{
    protected $fillable = [
        'pickup_fee', 'minimum_fare', 'day_price_per_km',
        'night_pickup_fee', 'night_minimum_fare', 'night_price_per_km', 'night_starts_at', 'night_ends_at',
        'online_payment',
    ];

    /**
     * Used until the fares are saved in the administration: the maximums of
     * Martinique in 2026 (order R02-2026-01-30-00004), with rates C and D.
     */
    protected $attributes = [
        'pickup_fee' => '3.99',
        'minimum_fare' => '8.00',
        'day_price_per_km' => '2.48',
        'night_pickup_fee' => '3.99',
        'night_minimum_fare' => '8.00',
        'night_price_per_km' => '3.36',
        'night_starts_at' => '19:00',
        'night_ends_at' => '07:00',
        'online_payment' => false,
    ];

    protected $casts = [
        'pickup_fee' => 'decimal:2',
        'minimum_fare' => 'decimal:2',
        'day_price_per_km' => 'decimal:2',
        'night_pickup_fee' => 'decimal:2',
        'night_minimum_fare' => 'decimal:2',
        'night_price_per_km' => 'decimal:2',
        'online_payment' => 'boolean',
    ];

    /**
     * The variables of the .env file that online payment still needs. The
     * route is always checked with Google before asking for money.
     *
     * @return list<string>
     */
    public static function missingPaymentKeys(): array
    {
        return array_keys(array_filter([
            'STRIPE_SECRET' => blank(config('spencer-taxi.stripe.secret')),
            'GOOGLE_MAPS_SERVER_KEY' => blank(config('spencer-taxi.google.server_key')),
        ]));
    }

    public function acceptsOnlinePayment(): bool
    {
        return $this->online_payment && self::missingPaymentKeys() === [];
    }

    public static function current(): self
    {
        return self::query()->oldest('id')->first() ?? new self;
    }
}
