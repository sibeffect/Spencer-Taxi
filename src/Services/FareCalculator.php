<?php

namespace Sibeffect\SpencerTaxi\Services;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Sibeffect\SpencerTaxi\Models\TaxiFare;

/**
 * Amounts are exact until the end: floats are never used.
 */
class FareCalculator
{
    /** Public holidays of Martinique, as month-day. */
    private const array HOLIDAYS = ['01-01', '05-01', '05-08', '05-22', '07-14', '08-15', '11-01', '11-11', '12-25'];

    /** Easter Monday, Ascension and Whit Monday, in days after Easter. */
    private const array EASTER_HOLIDAYS = [1, 39, 50];

    /**
     * @param  int  $distance  In metres
     * @param  int  $duration  In seconds
     * @param  CarbonImmutable  $departure  In the time zone of the territory
     * @return array{pickup: string, day_distance: string, day: string, night_distance: string, night: string, minimum_applied: bool, total: string}
     */
    public function calculate(TaxiFare $fare, int $distance, int $duration, CarbonImmutable $departure): array
    {
        // The distance is shared between both rates, in proportion to the time.
        $nightDistance = BigRational::of($distance)->dividedBy(1000)
            ->multipliedBy($this->nightSeconds($fare, $departure, $duration))
            ->dividedBy($duration);
        $dayDistance = BigRational::of($distance)->dividedBy(1000)->minus($nightDistance);

        // The pickup fee and the minimum are those of the departure time.
        $isNight = $this->isNight($fare, $departure);
        $pickup = $isNight ? $fare->night_pickup_fee : $fare->pickup_fee;
        $minimum = $isNight ? $fare->night_minimum_fare : $fare->minimum_fare;

        $day = $dayDistance->multipliedBy($fare->day_price_per_km);
        $night = $nightDistance->multipliedBy($fare->night_price_per_km);
        $total = $day->plus($night)->plus($pickup);
        $isMinimum = $total->isLessThan($minimum);

        return [
            'pickup' => $this->round($pickup),
            'day_distance' => $this->round($dayDistance),
            'day' => $this->round($day),
            'night_distance' => $this->round($nightDistance),
            'night' => $this->round($night),
            'minimum_applied' => $isMinimum,
            'total' => $this->round($isMinimum ? $minimum : $total),
        ];
    }

    private function nightSeconds(TaxiFare $fare, CarbonImmutable $departure, int $duration): int
    {
        $end = $departure->addSeconds($duration);
        $seconds = 0;

        for ($cursor = $departure; $cursor < $end; $cursor = $next) {
            $changes = array_filter([
                $cursor->setTimeFromTimeString($fare->night_ends_at),
                $cursor->setTimeFromTimeString($fare->night_starts_at),
                $cursor->addDay()->startOfDay(),
                $end,
            ], fn (CarbonImmutable $change): bool => $change > $cursor);
            $next = min($changes);

            if ($this->isNight($fare, $cursor)) {
                $seconds += $next->getTimestamp() - $cursor->getTimestamp();
            }
        }

        return $seconds;
    }

    private function isNight(TaxiFare $fare, CarbonImmutable $time): bool
    {
        $hour = $time->format('H:i');

        return $hour >= $fare->night_starts_at || $hour < $fare->night_ends_at
            || $time->isSunday() || $this->isHoliday($time);
    }

    private function isHoliday(CarbonImmutable $date): bool
    {
        if (in_array($date->format('m-d'), self::HOLIDAYS, true)) {
            return true;
        }

        $easter = CarbonImmutable::parse("{$date->year}-03-21", $date->timezone)->addDays(easter_days($date->year));

        return array_any(self::EASTER_HOLIDAYS, fn (int $days): bool => $easter->addDays($days)->isSameDay($date));
    }

    private function round(BigNumber|string $amount): string
    {
        return (string) BigDecimal::of(BigNumber::of($amount)->toScale(2, RoundingMode::HalfUp));
    }
}
