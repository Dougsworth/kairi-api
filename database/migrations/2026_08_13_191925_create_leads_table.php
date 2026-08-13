<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('vendor_id');
            $table->string('itinerary_id')->nullable();
            $table->string('name')->nullable();
            // Phone or email — whatever the traveller left for the vendor.
            $table->string('contact');
            $table->text('message')->nullable();
            $table->timestamps();

            $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
            $table->foreign('itinerary_id')->references('id')->on('itineraries')->nullOnDelete();
            $table->index(['vendor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
