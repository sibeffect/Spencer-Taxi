<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taxi_fares', function (Blueprint $table) {
            $table->decimal('night_pickup_fee', 8, 2)->default(0);
            $table->decimal('night_minimum_fare', 8, 2)->default(0);
        });

        // They were the same as during the day until now.
        DB::table('taxi_fares')->update([
            'night_pickup_fee' => DB::raw('pickup_fee'),
            'night_minimum_fare' => DB::raw('minimum_fare'),
        ]);
    }

    public function down(): void
    {
        Schema::table('taxi_fares', function (Blueprint $table) {
            $table->dropColumn(['night_pickup_fee', 'night_minimum_fare']);
        });
    }
};
