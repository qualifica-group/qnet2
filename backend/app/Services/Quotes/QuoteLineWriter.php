<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\DataObjects\Quotes\QuoteLineData;
use App\Enums\ProductUsage;
use App\Enums\QuoteLineType;
use App\Enums\SupplierCommissionDirection;
use App\Models\Contract;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\VatRate;
use App\Products\SupplierCommissionLookup;
use App\Services\Commissions\QuoteLineCommissionWriter;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class QuoteLineWriter
{
    public function __construct(
        private readonly QuoteTotalsCalculator $calculator,
        private readonly QuoteLineCommissionWriter $commissionWriter,
        private readonly CostLineAllocationResolver $allocationResolver,
        private readonly SupplierCommissionEnablement $enablement,
        private readonly SupplierCommissionLookup $supplierCommissions,
        private readonly QuoteLineWorkOrderLock $workOrderLock,
    ) {}

    /**
     * @param  array<int, QuoteLineData>  $lines
     * @param  array<int, QuoteLine>|null  $revenueLines  spec 0144, D-4: the REVENUE rows just persisted in the SAME request, keyed by their own submitted index — only read when $type is COST; null means `offer_lines` was not submitted at all.
     * @return array<int, QuoteLine> the saved rows, keyed by $lines' own payload index
     */
    public function sync(Quote $quote, QuoteLineType $type, array $lines, ?array $revenueLines = null): array
    {
        $existing = QuoteLine::query()
            ->where('quote_id', $quote->id)
            ->where('line_type', $type)
            ->get()
            ->keyBy('id');
        $submittedIds = array_values(array_filter(array_map(
            static fn (QuoteLineData $line): ?int => $line->id,
            $lines,
        )));

        if (count($submittedIds) !== count(array_unique($submittedIds))
            || collect($submittedIds)->contains(fn (int $id): bool => ! $existing->has($id))) {
            throw ValidationException::withMessages([
                $type === QuoteLineType::Revenue ? 'offer_lines' : 'cost_lines' => [
                    __('commission_configurations.invalid_quote_line_id'),
                ],
            ]);
        }

        // Spec 0360, D-4: before any write, so a refused save leaves every row as it was.
        if ($type === QuoteLineType::Revenue) {
            $this->workOrderLock->assertRespected($lines, $existing);
            $this->assertContractKeepsProduct($quote, $lines, $existing);
        }

        $this->assertProductsUsable($type, $lines, $existing);

        $rates = $this->resolveVatRates($lines);
        $units = $this->resolveProductUnits($lines);
        $supplierEnabled = $type === QuoteLineType::Revenue
            ? $this->enablement->enabledForProducts(array_map(static fn (QuoteLineData $line): int => $line->productId, $lines))
            : [];
        // Spec 0144, D-2/D-4: only a COST row ever carries an allocation — a
        // REVENUE row's own `offer_line_id` is always NULL, so resolving it
        // for the other type would be dead work at best.
        $allocations = $type === QuoteLineType::Cost
            ? $this->allocationResolver->resolve($quote, $lines, $revenueLines)
            : [];

        $saved = [];

        foreach (array_values($lines) as $index => $data) {
            /** @var QuoteLine|null $line */
            $line = $data->id === null ? null : $existing->get($data->id);
            $isNew = $line === null;
            $line ??= new QuoteLine(['quote_id' => $quote->id, 'line_type' => $type]);
            $productChanged = ! $isNew && $line->product_id !== $data->productId;
            // Spec 0320, D-5: an omitted key keeps the stored supplier of an
            // untouched row; a new row or a product change starts from none.
            $supplierId = $data->hasSupplier || $isNew || $productChanged ? $data->supplierId : $line->supplier_id;
            $supplierChanged = ! $isNew && $line->supplier_id !== $supplierId;
            $rate = $data->vatRateId === null ? null : ($rates[$data->vatRateId] ?? null);
            // Spec 0320, D-23: a supplier paid through a commission costs 0 here,
            // except on a legacy import, whose prices are historical facts.
            $unitPrice = $type === QuoteLineType::Cost && ! $data->keepsUnitPrice && ($isNew || $productChanged || $supplierChanged) && $supplierId !== null
                && $this->supplierCommissions->hasCommission($data->productId, $supplierId)
                ? 0.0
                : $data->unitPrice;
            $amounts = $this->calculator->lineAmounts($data->quantity, $unitPrice, $rate);

            $line->fill([
                'product_id' => $data->productId,
                'supplier_id' => $supplierId,
                'quantity' => $data->quantity,
                'unit_price' => $unitPrice,
                'vat_rate_id' => $data->vatRateId,
                // Spec 0088, D-5 (AC-054/AC-055): frozen from the Product ONLY
                // when the row is created or its product actually changes —
                // NEVER on a resubmit of an otherwise-untouched line. offer_
                // lines/cost_lines full-replace (D-8) resends every row on
                // every quote save, so resolving this key unconditionally
                // would silently re-sync every line to its product's CURRENT
                // unit on the very next unrelated edit, erasing the freeze
                // (bug found by the verifier, fixed 2026-09-01).
                'unit_of_measure_id' => $isNew || $productChanged ? ($units[$data->productId] ?? null) : $line->unit_of_measure_id,
                // Spec 0202, D-3 + spec 0306, D-6a: same freeze rule as the unit
                // above — written ONLY when the REVENUE row is created or its
                // product changes (null = typology switched off). The real
                // direction then comes from the commission writer. A COST row
                // never has one.
                'supplier_commission_direction' => $type === QuoteLineType::Cost
                    ? null
                    : ($isNew || $productChanged ? $this->initialDirection($supplierEnabled[$data->productId] ?? false, $line->supplier_commission_direction) : $line->supplier_commission_direction),
                'additional_description' => $data->hasAdditionalDescription ? $data->additionalDescription : $line->additional_description,
                'net_amount' => $amounts['net'],
                'vat_amount' => $amounts['vat'],
                'total_amount' => $amounts['total'],
                'sort_order' => $data->sortOrder ?? $index,
                // Spec 0144, D-2/D-3: full-replace like every other column on
                // this row — a COST row resubmitted without either key goes
                // back to a generic cost, exactly like it would for quantity
                // or unit_price. Never set on a REVENUE row.
                'offer_line_id' => $allocations[$index] ?? null,
            ])->save();

            $saved[$index] = $line;

            if ($type === QuoteLineType::Revenue) {
                // Spec 0320, D-7: a new supplier re-asks the defaults, like a new product.
                $this->commissionWriter->sync($line, $data->commissions, $productChanged || $supplierChanged);
            } else {
                $line->commissions()->delete();
            }
        }

        $existing->except($submittedIds)->each->delete();
        $quote->unsetRelations();

        return $saved;
    }

    /**
     * Spec 0442, D-3: an offer under contract keeps at least one product. An
     * offer that already has none (contracts born before the rule) may still
     * resubmit its empty set.
     *
     * @param  array<int, QuoteLineData>  $lines
     * @param  Collection<int, QuoteLine>  $existing
     */
    private function assertContractKeepsProduct(Quote $quote, array $lines, Collection $existing): void
    {
        if ($lines === [] && $existing->isNotEmpty() && Contract::query()->where('quote_id', $quote->id)->exists()) {
            throw ValidationException::withMessages(['offer_lines' => [__('quotes.contract_requires_product')]]);
        }
    }

    /** Neutral PAID (revenue = taxable amount) until a Supplier commission sets the real direction. */
    private function initialDirection(bool $supplierEnabled, ?SupplierCommissionDirection $current): ?SupplierCommissionDirection
    {
        return $supplierEnabled ? ($current ?? SupplierCommissionDirection::Paid) : null;
    }

    /**
     * Spec 0142, D-5: every row that is new, or whose product changes, must
     * carry a product usable on this tab (Sellable for REVENUE, Usable as
     * cost for COST). A persisted row resubmitting its own product is exempt,
     * so a historic quote stays saveable after its product's usages change.
     * Enforced HERE because every channel (Offerte, Gestione Richieste,
     * inline edit, Lead conversion) reaches this one writer.
     *
     * @param  array<int, QuoteLineData>  $lines
     * @param  Collection<int, QuoteLine>  $existing
     */
    private function assertProductsUsable(QuoteLineType $type, array $lines, Collection $existing): void
    {
        $toCheck = array_filter(
            array_values($lines),
            static fn (QuoteLineData $line): bool => $line->id === null || $existing->get($line->id)?->product_id !== $line->productId,
        );

        if ($toCheck === []) {
            return;
        }

        $usage = ProductUsage::forLineType($type);
        $usable = Product::query()
            ->whereIn('id', array_unique(array_map(static fn (QuoteLineData $line): int => $line->productId, $toCheck)))
            ->whereJsonContains('usages', $usage->value)
            ->pluck('id')
            ->all();
        $field = $type === QuoteLineType::Revenue ? 'offer_lines' : 'cost_lines';
        $errors = [];

        foreach ($toCheck as $index => $line) {
            if (! in_array($line->productId, $usable, true)) {
                $errors["{$field}.{$index}.product_id"] = [__('quotes.product_not_usable.'.$usage->value)];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<int, QuoteLineData> $lines @return array<int, float> */
    private function resolveVatRates(array $lines): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (QuoteLineData $line): ?int => $line->vatRateId,
            $lines,
        ))));

        return $ids === [] ? [] : VatRate::query()
            ->whereIn('id', $ids)
            ->pluck('rate', 'id')
            ->map(static fn (mixed $rate): float => (float) $rate)
            ->all();
    }

    /**
     * The unit of measure currently set on each submitted line's Product
     * (spec 0088, D-5), keyed by product id — the value frozen onto the
     * line's own `unit_of_measure_id` at this exact write, mirroring
     * resolveVatRates()'s batch shape.
     *
     * @param  array<int, QuoteLineData>  $lines
     * @return array<int, int|null>
     */
    private function resolveProductUnits(array $lines): array
    {
        $ids = array_values(array_unique(array_map(
            static fn (QuoteLineData $line): int => $line->productId,
            $lines,
        )));

        return $ids === [] ? [] : Product::query()
            ->whereIn('id', $ids)
            ->pluck('unit_of_measure_id', 'id')
            ->all();
    }
}
