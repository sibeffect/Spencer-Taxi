<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxi_bookings', function (Blueprint $table) {
            $table->id();
            // In the links sent to the customer.
            $table->uuid('token')->unique();
            // Chosen by the browser, so that a double click books only once.
            $table->uuid('submission')->unique();
            $table->string('status', 20)->index();
            $table->string('payment_method', 20);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email');
            $table->string('phone', 30);
            $table->string('notes', 500)->nullable();
            $table->string('start_label');
            $table->string('start_place_id');
            $table->string('end_label');
            $table->string('end_place_id');
            $table->dateTime('departure_at')->index();
            $table->unsignedInteger('distance');
            $table->unsignedInteger('duration');
            // Whether the route was checked with Google by the server.
            $table->boolean('is_route_verified');
            $table->decimal('price', 8, 2);
            $table->string('stripe_session_id')->nullable()->unique();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('confirmation_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::table('taxi_fares', function (Blueprint $table) {
            $table->boolean('online_payment')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('taxi_fares', function (Blueprint $table) {
            $table->dropColumn('online_payment');
        });

        Schema::dropIfExists('taxi_bookings');
    }
};
