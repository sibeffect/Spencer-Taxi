<?php

use Illuminate\Support\Facades\Route;
use Sibeffect\SpencerTaxi\Http\BookingController;
use Sibeffect\SpencerTaxi\Http\EstimateController;

Route::prefix('spencer-taxi')->name('spencer-taxi.')->group(function () {
    // Without a session: nobody is signed in, and the limits are per IP address.
    Route::get('estimate', EstimateController::class)->middleware('throttle:60,1')->name('estimate');
    Route::post('bookings', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
    Route::post('stripe/webhook', [BookingController::class, 'webhook'])->middleware('throttle:120,1')->name('stripe.webhook');

    Route::middleware(['web', 'throttle:30,1'])->group(function () {
        Route::get('bookings/{token}', [BookingController::class, 'show'])->whereUuid('token')->name('bookings.show');
        Route::get('bookings/{token}/pay', [BookingController::class, 'pay'])->whereUuid('token')->name('bookings.pay');
    });
});
