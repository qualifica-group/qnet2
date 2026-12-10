<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The spent amount is no longer a month counter: it is summed from the cost ledger (spec 0458), which a
 * reset never touches. The reservations lose their month with it. Going back rebuilds the counters of the
 * current UTC month from the ledger, so the old code does not start the month at zero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ai_spend_counters');
        Schema::table('ai_cost_reservations', function (Blueprint $table) {
            $table->dropIndex(['period', 'user_id']);
            $table->dropColumn('period');
        });
    }

    public function down(): void
    {
        $period = now()->format('Y-m');
        Schema::table('ai_cost_reservations', function (Blueprint $table) use ($period) {
            $table->char('period', 7)->default($period);
            $table->index(['period', 'user_id']);
        });
        Schema::create('ai_spend_counters', function (Blueprint $table) {
            $table->id();
            $table->char('period', 7);
            $table->unsignedBigInteger('user_id')->default(0);
            $table->decimal('spent_usd', 20, 12)->default(0);
            $table->timestamps();

            $table->unique(['period', 'user_id']);
        });

        $month = DB::table('ai_cost_entries')->where('created_at', '>=', now()->startOfMonth());
        $total = (clone $month)->selectRaw('COALESCE(SUM(cost_usd), 0) as spent_usd')->value('spent_usd');
        $rows = $month->groupBy('user_id')->selectRaw('user_id, SUM(cost_usd) as spent_usd')->get()
            ->map(fn (object $row): array => ['user_id' => $row->user_id, 'spent_usd' => $row->spent_usd])
            ->push(['user_id' => 0, 'spent_usd' => $total]);
        DB::table('ai_spend_counters')->insert($rows->map(fn (array $row): array => [
            ...$row, 'period' => $period, 'created_at' => now(), 'updated_at' => now(),
        ])->all());
    }
};
