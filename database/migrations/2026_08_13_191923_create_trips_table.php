<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('itinerary_id');
            $table->string('passenger');
            $table->string('email')->nullable();
            $table->string('origin', 3)->nullable();
            $table->date('depart_date');
            $table->date('return_date');
            $table->string('flight_booking_reference')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('total_currency', 3)->default('USD');
            $table->string('status')->default('confirmed');
            // Everything is Duffel test mode until real payments land.
            $table->boolean('sandbox')->default(true);
            $table->timestamps();

            $table->foreign('itinerary_id')->references('id')->on('itineraries')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
