<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_lines', function (Blueprint $table) {
            $table->id();
            $table->string('trip_id');
            // flight | vendor | note
            $table->string('kind');
            $table->string('label');
            $table->text('detail')->nullable();
            // Null for informational lines that carry no bookable price.
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            // The receipt reads in a fixed order: flight first, then vendors.
            $table->unsignedSmallInteger('position')->default(0);

            $table->foreign('trip_id')->references('id')->on('trips')->cascadeOnDelete();
            $table->index(['trip_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_lines');
    }
};
