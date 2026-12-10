<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every position of the chain has its own reasoning level and preferred provider: the reserves keep them on
 * their rows (the main model keeps them on the settings row). Null is the default of the model, and for the
 * provider "the fastest at the moment".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_fallback_models', function (Blueprint $table): void {
            $table->string('reasoning_effort', 16)->nullable()->after('model_id');
            $table->string('preferred_provider', 120)->nullable()->after('reasoning_effort');
        });
    }

    public function down(): void
    {
        Schema::table('ai_fallback_models', function (Blueprint $table): void {
            $table->dropColumn(['reasoning_effort', 'preferred_provider']);
        });
    }
};
