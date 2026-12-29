<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxi_fares', function (Blueprint $table) {
            $table->id();
            $table->decimal('pickup_fee', 8, 2);
            $table->decimal('minimum_fare', 8, 2);
            $table->decimal('day_price_per_km', 8, 2);
            $table->decimal('night_price_per_km', 8, 2);
            $table->string('night_starts_at', 5);
            $table->string('night_ends_at', 5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taxi_fares');
    }
};
