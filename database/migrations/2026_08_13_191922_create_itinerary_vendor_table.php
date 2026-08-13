<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The JSON store kept these as an array on each itinerary and looked
        // each vendor up one at a time. As a pivot they load in one query.
        Schema::create('itinerary_vendor', function (Blueprint $table) {
            $table->string('itinerary_id');
            $table->string('vendor_id');
            $table->text('reason');

            $table->primary(['itinerary_id', 'vendor_id']);
            $table->foreign('itinerary_id')->references('id')->on('itineraries')->cascadeOnDelete();
            $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_vendor');
    }
};
