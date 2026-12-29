<?php

namespace Sibeffect\SpencerTaxi\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Checks a route from the server, with a private key: the browser could send
 * any distance and any address.
 */
class GoogleRoutes
{
    public function isConfigured(): bool
    {
        return filled(config('spencer-taxi.google.server_key'));
    }

    /**
     * @return array{distance: int, duration: int}
     */
    public function route(string $startPlaceId, string $endPlaceId, CarbonImmutable $departure): array
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => config('spencer-taxi.google.server_key'),
            'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration',
        ])->acceptJson()->timeout(10)->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
            'origin' => ['placeId' => $startPlaceId],
            'destination' => ['placeId' => $endPlaceId],
            'travelMode' => 'DRIVE',
            'routingPreference' => 'TRAFFIC_AWARE',
            // Google refuses a time in the past, even by a second.
            ...($departure->isAfter(now()->addMinute()) ? ['departureTime' => $departure->utc()->format('Y-m-d\TH:i:s\Z')] : []),
        ]);

        $distance = (int) $response->json('routes.0.distanceMeters');
        // Looks like "165s".
        $duration = (int) $response->json('routes.0.duration');

        if (! $response->successful() || $distance < 1 || $duration < 1) {
            throw new RuntimeException("Google Routes: HTTP {$response->status()}, no valid route.");
        }

        return ['distance' => $distance, 'duration' => $duration];
    }

    public function address(string $placeId): string
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => config('spencer-taxi.google.server_key'),
            'X-Goog-FieldMask' => 'displayName,formattedAddress',
        ])->acceptJson()->timeout(10)->get('https://places.googleapis.com/v1/places/'.rawurlencode($placeId), ['languageCode' => 'fr']);

        $address = $response->json('formattedAddress');

        if (! $response->successful() || ! is_string($address)) {
            throw new RuntimeException("Google Places: HTTP {$response->status()}, no address.");
        }

        $name = (string) $response->json('displayName.text');

        return mb_substr($name === '' || str_contains($address, $name) ? $address : "{$name}, {$address}", 0, 255);
    }
}
