<?php

namespace Sibeffect\SpencerTaxi\Http;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Sibeffect\SpencerTaxi\Models\TaxiFare;
use Sibeffect\SpencerTaxi\Services\FareCalculator;

/**
 * The price displayed with a route. The distance comes from the browser: a
 * booking must not rely on it, but ask Google for the route from the server.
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
        $price = $calculator->calculate($fare, (int) $data['distance'], (int) $data['duration'], $departure);

        $lines = [['label' => 'Prise en charge', 'amount' => $this->money($price['pickup'])]];

        foreach (['day' => 'Tarif jour', 'night' => 'Tarif nuit, dimanche et jours fériés'] as $rate => $label) {
            if ($price["{$rate}_distance"] !== '0.00') {
                $lines[] = [
                    'label' => sprintf('%s : %s km × %s', $label, str_replace('.', ',', $price["{$rate}_distance"]), $this->money($fare->getAttribute("{$rate}_price_per_km"))),
                    'amount' => $this->money($price[$rate]),
                ];
            }
        }

        if ($price['minimum_applied']) {
            $lines[] = ['label' => 'Course minimum appliquée', 'amount' => $this->money($price['total'])];
        }

        return response()->json(['total' => $this->money($price['total']), 'lines' => $lines]);
    }

    /**
     * Formatting only: the amount is already calculated and rounded.
     */
    private function money(string $amount): string
    {
        return (string) Number::currency((float) $amount, 'EUR', 'fr');
    }
}
