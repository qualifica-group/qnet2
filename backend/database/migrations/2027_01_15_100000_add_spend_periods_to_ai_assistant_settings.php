<?php

use App\Enums\AiSpendPeriod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Period of the spend limits and last reset of the company limit (spec 0458). Three periods, one for the
 * company, the functions and the people, all monthly at the start: the amounts in force do not change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            foreach (['spend_period_total', 'spend_period_function', 'spend_period_person'] as $column) {
                $table->string($column, 16)->default(AiSpendPeriod::Monthly->value);
            }
            $table->timestamp('spend_total_reset_at')->nullable();
            $table->foreignId('spend_total_reset_by_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('spend_total_reset_by_id');
            $table->dropColumn(['spend_period_total', 'spend_period_function', 'spend_period_person', 'spend_total_reset_at']);
        });
    }
};
