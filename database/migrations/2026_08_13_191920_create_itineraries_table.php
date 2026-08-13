<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itineraries', function (Blueprint $table) {
            // Ids like "ai-3f2a9c1b" appear in shareable trip URLs.
            $table->string('id')->primary();
            $table->string('title');
            $table->unsignedTinyInteger('days');
            $table->jsonb('tags');
            $table->text('vibe')->nullable();
            $table->text('description');
            $table->string('estimated_budget');
            $table->string('best_for');
            // What the source reel was about, e.g. "Santorini, Greece".
            $table->string('reel_destination')->nullable();
            $table->string('destination_airport', 3)->nullable();

            // The source reel is always exactly one per itinerary, so it lives
            // here rather than in a table that would only ever hold 1:1 rows.
            $table->text('reel_url')->nullable();
            $table->string('reel_platform');
            $table->string('reel_author')->nullable();
            $table->text('reel_caption');
            $table->jsonb('reel_hashtags');
            $table->text('reel_thumbnail_url')->nullable();

            $table->string('generator');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itineraries');
    }
};
