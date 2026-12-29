<?php

use Illuminate\Support\Facades\Blade;

it('displays the fields and the map', function () {
    config()->set('spencer-taxi.google.key', 'browser-key');

    $html = Blade::render('<x-spencer-taxi::route-calculator class="my-form" />');

    expect($html)->toContain('my-form', 'id="taxi-start"', 'id="taxi-end"', 'id="taxi-date"', 'id="taxi-time"', 'browser-key', 'data-map')
        ->not->toContain('GOOGLE_MAPS_API_KEY');
});

it('explains that the key is missing', function () {
    config()->set('spencer-taxi.google.key', null);

    expect(Blade::render('<x-spencer-taxi::route-calculator />'))->toContain('GOOGLE_MAPS_API_KEY');
});

it('adds the script once', function () {
    $html = Blade::render('<x-spencer-taxi::route-calculator /><x-spencer-taxi::route-calculator />');

    expect(substr_count($html, 'function loadGoogleMaps'))->toBe(1);
});
