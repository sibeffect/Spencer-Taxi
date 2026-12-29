<?php

return [

    'google' => [
        /*
         * Visible in the browser, as the map needs it: in the Google Cloud
         * console, restrict it to the domain of the site and to these APIs:
         * Maps JavaScript API, Places API (New) and Routes API.
         */
        'key' => env('GOOGLE_MAPS_API_KEY'),

        /*
         * Private, never sent to the browser. Checks the routes that are booked:
         * restrict it to the IP address of the server, Routes API and Places API (New).
         */
        'server_key' => env('GOOGLE_MAPS_SERVER_KEY'),

        // Identifies the style of the map. DEMO_MAP_ID is for development.
        'map_id' => env('GOOGLE_MAPS_MAP_ID', 'DEMO_MAP_ID'),
    ],

    'stripe' => [
        // Private. Starts with sk_test_ for tests and sk_live_ for real payments.
        'secret' => env('STRIPE_SECRET'),
    ],

    // Of the departure times, wherever the visitor is.
    'timezone' => 'America/Martinique',

    // Addresses are only suggested in this area: Martinique.
    'bounds' => [
        'south' => 14.35,
        'west' => -61.27,
        'north' => 14.92,
        'east' => -60.77,
    ],

];
