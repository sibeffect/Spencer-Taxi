<?php

use Illuminate\Support\Facades\Route;
use Sibeffect\SpencerTaxi\Http\EstimateController;

// Without a session: nothing is stored, and the limit is per IP address.
Route::get('spencer-taxi/estimate', EstimateController::class)
    ->middleware('throttle:60,1')
    ->name('spencer-taxi.estimate');
