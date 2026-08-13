<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerary_days', function (Blueprint $table) {
            $table->id();
            $table->string('itinerary_id');
            $table->unsignedTinyInteger('day');
            $table->string('title');
            $table->string('location');
            // Only some days carry map pins — 20 of 62 in the migrated data.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('morning');
            $table->text('afternoon');
            $table->text('evening');
            $table->text('tips')->nullable();

            $table->foreign('itinerary_id')->references('id')->on('itineraries')->cascadeOnDelete();
            $table->unique(['itinerary_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_days');
    }
};
