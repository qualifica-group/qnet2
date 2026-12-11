<?php

namespace Database\Seeders;

use App\Models\QuoteLine;
use App\Models\WorkOrderCost;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * One-shot restoring the actual costs LegacyOrphanWorkOrderCostsCleanupSeeder
 * deleted by mistake (user report 2026-12-10, COM-15056 and COM-15058):
 * `php artisan db:seed --class=LegacyOrphanWorkOrderCostsRestoreSeeder --force`.
 *
 * The import wrote some legacy costs twice, once on the service's line and
 * once unattributed. On a few commesse a user had already removed the copy on
 * the line and kept (often renamed) the unattributed one, so the cleanup left
 * no copy at all and the totals fell below the legacy. A cost is restored when
 * the cleanup deleted it (no causer, no line), a user deleted its twin on a
 * line before (same commessa, product, quantity and unit price) and the
 * commessa has no such cost now. It comes back with its id and the user's text,
 * on the twin's line as in the legacy. Run after the cleanup seeder; a re-run
 * finds nothing.
 */
class LegacyOrphanWorkOrderCostsRestoreSeeder extends Seeder
{
    public function run(): void
    {
        // Step 1: the deleted costs whose only remaining copy the cleanup removed
        $costs = $this->restorableCosts();

        if ($costs->isEmpty()) {
            $this->command?->info('Nessun costo effettivo da ripristinare: nulla da fare.');

            return;
        }

        // Step 2: restore them all or none
        DB::transaction(static fn () => $costs->each(static fn (array $attributes): bool => (new WorkOrderCost)->forceFill($attributes)->save()));

        // Step 3: what came back, per commessa
        $restored = WorkOrderCost::query()->whereKey($costs->pluck('id'))->with(['workOrder:id,code', 'product:id,name'])->orderBy('id')->get();
        $this->command?->table(
            ['Commessa', 'Costo', 'Prodotto', 'Descrizione', 'Riga', 'Imponibile'],
            $restored->map(static fn (WorkOrderCost $cost): array => [
                $cost->workOrder->code,
                $cost->id,
                $cost->product->name,
                $cost->additional_description,
                $cost->quote_line_id,
                $cost->net_amount,
            ])->all(),
        );
        $this->command?->info(sprintf(
            'Ripristinati %d costi effettivi su %d commesse, imponibile %s.',
            $restored->count(),
            $restored->unique('work_order_id')->count(),
            number_format((float) $restored->sum('net_amount'), 2, ',', '.'),
        ));
    }

    /**
     * Attributes of each cost to restore (its id included), in deletion order.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function restorableCosts(): Collection
    {
        $deletions = Activity::query()
            ->where('subject_type', (new WorkOrderCost)->getMorphClass())
            ->where('event', 'deleted')
            ->orderBy('id')
            ->get();
        $usedTwins = [];
        $restorable = collect();

        foreach ($deletions->whereNull('causer_id') as $cleanup) {
            $attributes = $cleanup->properties['old'] ?? [];

            if (($attributes['quote_line_id'] ?? null) !== null || WorkOrderCost::query()->whereKey($cleanup->subject_id)->exists()) {
                continue;
            }

            $twin = $deletions->first(fn (Activity $deletion): bool => $deletion->causer_id !== null
                && $deletion->id < $cleanup->id
                && ! isset($usedTwins[$deletion->id])
                && ($deletion->properties['old']['quote_line_id'] ?? null) !== null
                && $this->sameCost($deletion->properties['old'], $attributes));

            if ($twin === null || $this->stillOnWorkOrder($attributes)) {
                continue;
            }

            $usedTwins[$twin->id] = true;
            $lineId = $twin->properties['old']['quote_line_id'];
            $restorable->push([
                ...$attributes,
                'id' => $cleanup->subject_id,
                'quote_line_id' => QuoteLine::query()->whereKey($lineId)->exists() ? $lineId : null,
            ]);
        }

        return $restorable;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private function sameCost(array $a, array $b): bool
    {
        return ($a['work_order_id'] ?? null) === ($b['work_order_id'] ?? null)
            && ($a['product_id'] ?? null) === ($b['product_id'] ?? null)
            && (float) ($a['quantity'] ?? 0) === (float) ($b['quantity'] ?? 0)
            && (float) ($a['unit_price'] ?? 0) === (float) ($b['unit_price'] ?? 0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function stillOnWorkOrder(array $attributes): bool
    {
        return WorkOrderCost::query()
            ->where('work_order_id', $attributes['work_order_id'])
            ->where('product_id', $attributes['product_id'])
            ->where('quantity', $attributes['quantity'])
            ->where('unit_price', $attributes['unit_price'])
            ->exists();
    }
}
