<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The prices of the direct services are no longer typed: they come from the public OpenRouter catalog. The rows
 * held only test data. `down()` brings the table back empty, as `create_ai_assistant_service_tables` made it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ai_direct_model_prices');
    }

    public function down(): void
    {
        Schema::create('ai_direct_model_prices', function (Blueprint $table) {
            $table->id();
            $table->string('service', 16);
            $table->string('model_id', 120);
            $table->decimal('input_usd_per_million', 14, 6);
            $table->decimal('output_usd_per_million', 14, 6);
            $table->decimal('cache_read_usd_per_million', 14, 6)->nullable();
            $table->decimal('cache_write_usd_per_million', 14, 6)->nullable();
            $table->decimal('reasoning_usd_per_million', 14, 6)->nullable();
            $table->timestamps();
            $table->unique(['service', 'model_id']);
        });
    }
};
