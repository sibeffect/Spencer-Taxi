<?php

namespace Sibeffect\SpencerTaxi\Http;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sibeffect\SpencerTaxi\Models\TaxiFare;
use Sibeffect\SpencerTaxi\Services\FareCalculator;
use Sibeffect\SpencerTaxi\Support\Money;

/**
 * The price displayed with a route. The distance comes from the browser: it is
 * checked again when the ride is booked.
 */
class EstimateController
{
    public function __invoke(Request $request, FareCalculator $calculator): JsonResponse
    {
        $data = $request->validate([
            'distance' => ['required', 'integer', 'min:1', 'max:500000'],
            'duration' => ['required', 'integer', 'min:1', 'max:86400'],
            'departure' => ['required', 'date_format:Y-m-d H:i'],
        ]);

        $fare = TaxiFare::current();
        $departure = CarbonImmutable::parse($data['departure'], config('spencer-taxi.timezone'));

        return response()->json(self::present(
            $fare,
            $calculator->calculate($fare, (int) $data['distance'], (int) $data['duration'], $departure),
        ));
    }

    /**
     * @param  array{pickup: string, day_distance: string, day: string, night_distance: string, night: string, minimum_applied: bool, total: string}  $price
     * @return array{price: string, total: string, lines: list<array{label: string, amount: string}>}
     */
    public static function present(TaxiFare $fare, array $price): array
    {
        $lines = [['label' => 'Prise en charge', 'amount' => Money::format($price['pickup'])]];

        foreach (['day' => 'Tarif jour', 'night' => 'Tarif nuit, dimanche et jours fériés'] as $rate => $label) {
            if ($price["{$rate}_distance"] !== '0.00') {
                $lines[] = [
                    'label' => sprintf('%s : %s km × %s', $label, str_replace('.', ',', $price["{$rate}_distance"]), Money::format($fare->getAttribute("{$rate}_price_per_km"))),
                    'amount' => Money::format($price[$rate]),
                ];
            }
        }

        if ($price['minimum_applied']) {
            $lines[] = ['label' => 'Course minimum appliquée', 'amount' => Money::format($price['total'])];
        }

        return ['price' => $price['total'], 'total' => Money::format($price['total']), 'lines' => $lines];
    }
}
