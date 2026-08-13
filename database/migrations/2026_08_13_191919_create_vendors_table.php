<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            // Slug ids like "seaview-cottage" are already public — keep them.
            $table->string('id')->primary();
            $table->string('name');
            $table->string('type');
            $table->string('specialty');
            $table->string('parish');
            $table->text('bio');
            $table->decimal('price_from', 10, 2)->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('instagram')->nullable();
            $table->text('avatar')->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('reviews')->default(0);
            $table->jsonb('quotes')->nullable();
            $table->boolean('verified')->default(false);
            // Demo seed entries, replaced by real onboarded vendors at launch.
            $table->boolean('sample')->default(false);
            $table->timestamps();

            $table->index(['type', 'parish']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
