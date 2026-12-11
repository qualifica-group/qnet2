<?php

namespace Database\Seeders;

use App\Migrations\Support\CostProductCatalogue;
use App\Models\WorkOrderCost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot deleting the legacy offer costs the migration imported as
 * "unattributed" actual costs of a commessa (user decision 2026-12-09):
 * `php artisan db:seed --class=LegacyOrphanWorkOrderCostsCleanupSeeder --force`.
 *
 * The legacy shows a commessa's costs only for its services, so a cost without
 * a service (often the offer's first estimate, later split per service) or on
 * a service no commessa of the offer has was never an actual cost there; the
 * import (spec 0189, G-23 before 2026-12-09) put it on the first commessa with
 * no line, counting it twice in the totals. Such a cost is recognised by:
 * migrated commessa, no line, a legacy cost product (note spese / livelli
 * dipendenti) and no "created" activity: the import wrote without activity
 * log, a user's cost always has one. The offer's COST lines are untouched.
 * Each deletion is logged; a re-run finds nothing. It also deletes a cost whose
 * copy on the line a user had already removed: LegacyOrphanWorkOrderCostsRestoreSeeder
 * must run after it.
 */
class LegacyOrphanWorkOrderCostsCleanupSeeder extends Seeder
{
    private const array LEGACY_COST_SOURCES = [CostProductCatalogue::EXPENSE_REPORTS, CostProductCatalogue::EMPLOYEE_LEVELS];

    public function run(): void
    {
        // Step 1: the costs the import created without a line on a migrated commessa
        $costs = $this->orphanCosts();

        if ($costs->isEmpty()) {
            $this->command?->info('Nessun costo effettivo orfano del legacy: nulla da fare.');

            return;
        }

        // Step 2: delete them all or none
        DB::transaction(static fn () => $costs->each->delete());

        // Step 3: what was removed, per commessa
        $this->command?->table(
            ['Commessa', 'Costo', 'Prodotto', 'Descrizione', 'Imponibile'],
            $costs->map(static fn (WorkOrderCost $cost): array => [
                $cost->workOrder->code,
                $cost->id,
                $cost->product->name,
                $cost->additional_description,
                $cost->net_amount,
            ])->all(),
        );
        $this->command?->info(sprintf(
            'Eliminati %d costi effettivi orfani su %d commesse, imponibile %s.',
            $costs->count(),
            $costs->unique('work_order_id')->count(),
            number_format((float) $costs->sum('net_amount'), 2, ',', '.'),
        ));
    }

    /**
     * @return Collection<int, WorkOrderCost>
     */
    public function orphanCosts(): Collection
    {
        return WorkOrderCost::query()
            ->whereNull('quote_line_id')
            ->whereHas('workOrder', static fn (Builder $query) => $query->whereNotNull('old_id'))
            ->whereHas('product', static fn (Builder $query) => $query->whereIn('old_source', self::LEGACY_COST_SOURCES))
            ->whereDoesntHave('activities', static fn (Builder $query) => $query->where('event', 'created'))
            ->with(['workOrder:id,code', 'product:id,name'])
            ->orderBy('work_order_id')
            ->orderBy('id')
            ->get();
    }
}
