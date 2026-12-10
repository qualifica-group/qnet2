<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema of the assistant improvements (spec 0456, ADR 0029, 0030, 0031): the active service, reasoning
 * level, provider preference and surface switches on the settings row, plus one table each for the
 * service credentials, the fallback models, the prices of the direct services, the operating parameters,
 * the instruction sections, the empty chat screen and the write policy. No existing row is rewritten:
 * the new settings columns default to today's behaviour (OpenRouter, no level, fastest provider, and
 * `null` surfaces meaning the value of the configuration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table) {
            $table->string('service', 16)->default('openrouter');
            $table->string('reasoning_effort', 16)->nullable();
            $table->string('preferred_provider', 120)->nullable();
            $table->boolean('floating_enabled')->nullable();
            $table->boolean('page_enabled')->nullable();
        });

        Schema::create('ai_service_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('service', 16)->unique();
            $table->text('api_key');
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ai_fallback_models', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('position')->unique();
            $table->string('model_id', 120);
            $table->timestamps();
        });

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

        Schema::create('ai_operating_parameter_settings', function (Blueprint $table) {
            $table->id();
            $table->json('values');
            $table->timestamps();
        });

        Schema::create('ai_instruction_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section', 32)->unique();
            $table->text('content');
            $table->timestamps();
        });

        Schema::create('ai_empty_screen_settings', function (Blueprint $table) {
            $table->id();
            $table->text('text');
            $table->json('suggestions');
            $table->timestamps();
        });

        Schema::create('ai_write_policy_settings', function (Blueprint $table) {
            $table->id();
            foreach (['threshold', 'hour_limit', 'day_limit'] as $prefix) {
                foreach (['create', 'modify', 'delete'] as $class) {
                    $table->unsignedInteger("{$prefix}_{$class}");
                }
            }
            $table->unsignedInteger('window_ms');
            $table->unsignedInteger('max_group');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'ai_write_policy_settings', 'ai_empty_screen_settings', 'ai_instruction_sections',
            'ai_operating_parameter_settings', 'ai_direct_model_prices', 'ai_fallback_models', 'ai_service_credentials',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('ai_assistant_settings', function (Blueprint $table) {
            $table->dropColumn(['service', 'reasoning_effort', 'preferred_provider', 'floating_enabled', 'page_enabled']);
        });
    }
};
