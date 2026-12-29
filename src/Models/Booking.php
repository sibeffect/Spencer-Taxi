<?php

namespace Sibeffect\SpencerTaxi\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Sibeffect\SpencerTaxi\Enums\BookingStatus;
use Sibeffect\SpencerTaxi\Enums\PaymentMethod;
use Sibeffect\SpencerTaxi\Support\Money;

/**
 * @property int $id
 * @property string $token
 * @property string $submission
 * @property BookingStatus $status
 * @property PaymentMethod $payment_method
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $phone
 * @property string|null $notes
 * @property string $start_label
 * @property string $start_place_id
 * @property string $end_label
 * @property string $end_place_id
 * @property CarbonImmutable $departure_at
 * @property int $distance
 * @property int $duration
 * @property bool $is_route_verified
 * @property string $price
 * @property string|null $stripe_session_id
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $confirmation_sent_at
 */
class Booking extends Model
{
    protected $table = 'taxi_bookings';

    protected $guarded = [];

    protected $casts = [
        'status' => BookingStatus::class,
        'payment_method' => PaymentMethod::class,
        'departure_at' => 'immutable_datetime',
        'distance' => 'integer',
        'duration' => 'integer',
        'is_route_verified' => 'boolean',
        'price' => 'decimal:2',
        'paid_at' => 'immutable_datetime',
        'confirmation_sent_at' => 'immutable_datetime',
    ];

    public function reference(): string
    {
        return 'T'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * In the time zone of the territory.
     */
    public function formattedDeparture(): string
    {
        return $this->departure_at->setTimezone(config('spencer-taxi.timezone'))->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm');
    }

    public function formattedPrice(): string
    {
        return Money::format($this->price);
    }

    public function url(): string
    {
        return route('spencer-taxi.bookings.show', $this->token);
    }

    /**
     * The route on Google Maps, for the driver.
     */
    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?'.http_build_query([
            'api' => 1,
            'origin' => $this->start_label,
            'origin_place_id' => $this->start_place_id,
            'destination' => $this->end_label,
            'destination_place_id' => $this->end_place_id,
            'travelmode' => 'driving',
        ]);
    }
}
