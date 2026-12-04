<?php

use App\Support\Morocco;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->string('name')->unique();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
        });

        // Reference data: needed in every environment, production included.
        foreach (Morocco::REGIONS as $region => $cities) {
            $regionId = DB::table('regions')->insertGetId(['name' => $region]);

            foreach ($cities as $city => [$latitude, $longitude]) {
                DB::table('cities')->insert([
                    'region_id' => $regionId, 'name' => $city, 'latitude' => $latitude, 'longitude' => $longitude,
                ]);
            }
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('opening_hours', 500)->nullable();
            // Filled from Google Places when an API key is configured.
            $table->string('google_place_id')->nullable();
            $table->string('google_maps_url', 500)->nullable();
            $table->decimal('google_rating', 2, 1)->nullable();
            $table->unsignedInteger('google_reviews')->nullable();
            $table->timestamp('google_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'opening_hours', 'google_place_id', 'google_maps_url', 'google_rating', 'google_reviews', 'google_synced_at']);
        });

        Schema::dropIfExists('cities');
        Schema::dropIfExists('regions');
    }
};
