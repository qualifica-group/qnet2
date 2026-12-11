<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\CourseSummary;

use App\Enums\WorkOrderType;
use App\Models\Product;
use App\Models\WorkOrder;
use App\Models\WorkOrderCost;
use App\Services\Table\TableQueryBuilder;
use App\Tables\CategoryTabs\FilterScopedAttributeColumns;
use App\Tables\ProductCategoryScopable;
use App\Tables\TableDefinition;
use App\Tables\TableRegistry;
use App\Tables\WorkOrders\QuoteScopedTableDefinition;
use Generator;
use Integrations\Formalab\Models\FormalabClass;
use Integrations\Formalab\Models\FormalabWorkOrderLink;

/**
 * Read side of the "Riepilogo corsi formazione" (spec 0456): the commesse the
 * Commesse grid shows (same state, page scope and visibility, through
 * TableQueryBuilder), each with its Formalab class, the advance and balance
 * collected and its actual costs summed per product.
 */
final class CourseSummaryReader
{
    public const string DOMAIN = 'work-orders';

    /** Commesse loaded per chunk: bounds memory and the IN lists. */
    private const int CHUNK_SIZE = 500;

    /** Work order attributes holding the advance and the balance collected (legacy `orderformaziones`). */
    private const string ADVANCE_ATTRIBUTE = 'gol_importo_anticipo';

    private const string BALANCE_ATTRIBUTE = 'gol_importo_saldo';

    private const int DECIMALS = 2;

    public function __construct(
        private readonly TableRegistry $registry,
        private readonly TableQueryBuilder $queryBuilder,
    ) {}

    /**
     * The ids of the commesse the grid state selects, in grid order (422 above the export cap).
     *
     * @param  array<string, mixed>  $state
     * @return list<int>
     */
    public function selectedIds(array $state): array
    {
        $max = (int) config('exports.max_rows');
        $ids = $this->queryBuilder->build($this->scopedDefinition($state), $state)
            ->limit($max + 1)
            ->pluck('work_orders.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($ids) > $max) {
            abort(422, __('formalab::messages.course_summary.too_many', ['max' => $max]));
        }

        return $ids;
    }

    /**
     * Actual costs (net) per commessa and product, and the cost products found, by name.
     *
     * @param  list<int>  $ids
     * @return array{costs: array<int, array<int, float>>, products: array<int, string>}
     */
    public function costs(array $ids): array
    {
        $costs = [];

        foreach (array_chunk($ids, self::CHUNK_SIZE) as $chunk) {
            $sums = WorkOrderCost::query()
                ->whereIn('work_order_id', $chunk)
                ->selectRaw('work_order_id, product_id, SUM(net_amount) as amount')
                ->groupBy('work_order_id', 'product_id')
                ->toBase()
                ->get();

            foreach ($sums as $sum) {
                $costs[(int) $sum->work_order_id][(int) $sum->product_id] = round((float) $sum->amount, self::DECIMALS);
            }
        }

        $productIds = collect($costs)->flatMap(fn (array $byProduct): array => array_keys($byProduct))->unique()->values()->all();
        $products = $productIds === [] ? [] : Product::query()->whereIn('id', $productIds)->pluck('name', 'id')->all();
        natcasesort($products);

        return ['costs' => $costs, 'products' => $products];
    }

    /**
     * One row per commessa, in grid order, keyed by work order id.
     *
     * @param  list<int>  $ids
     * @return Generator<int, array{code: string, title: string, class_code: string, edition: string, course: string, site: string, advance: float|null, balance: float|null}>
     */
    public function rows(array $ids): Generator
    {
        foreach (array_chunk($ids, self::CHUNK_SIZE) as $chunk) {
            $workOrders = WorkOrder::query()->whereIn('id', $chunk)->get(['id', 'code', 'title', 'attribute_values'])->keyBy('id');
            $classes = FormalabWorkOrderLink::query()
                ->with('formalabClass')
                ->whereIn('work_order_id', $chunk)
                ->get()
                ->mapWithKeys(fn (FormalabWorkOrderLink $link): array => [$link->work_order_id => $link->formalabClass]);

            foreach ($chunk as $id) {
                if ($workOrders->has($id)) {
                    yield $id => $this->row($workOrders->get($id), $classes->get($id));
                }
            }
        }
    }

    /**
     * @return array{code: string, title: string, class_code: string, edition: string, course: string, site: string, advance: float|null, balance: float|null}
     */
    private function row(WorkOrder $workOrder, ?FormalabClass $class): array
    {
        $classCode = (string) $class?->code;

        return [
            'code' => (string) $workOrder->code,
            'title' => (string) $workOrder->title,
            'class_code' => $classCode,
            'edition' => ClassEdition::fromCode($classCode),
            'course' => (string) $class?->title,
            'site' => $class === null ? '' : $this->site($class),
            'advance' => $this->amount($workOrder, self::ADVANCE_ATTRIBUTE),
            'balance' => $this->amount($workOrder, self::BALANCE_ATTRIBUTE),
        ];
    }

    /** "Name (City)", or whichever of the two is set (legacy rule). */
    private function site(FormalabClass $class): string
    {
        $name = trim((string) $class->site_name);
        $city = trim((string) $class->site_city);

        return match (true) {
            $name !== '' && $city !== '' => "{$name} ({$city})",
            default => $name !== '' ? $name : $city,
        };
    }

    private function amount(WorkOrder $workOrder, string $attribute): ?float
    {
        $value = $workOrder->attribute_values[$attribute] ?? null;

        return is_numeric($value) ? round((float) $value, self::DECIMALS) : null;
    }

    /**
     * The `work-orders` definition narrowed like the generic export (ExportService): the page's
     * commessa type and parent category, and the flexible columns of the filters.
     *
     * @param  array<string, mixed>  $state
     */
    private function scopedDefinition(array $state): TableDefinition
    {
        $definition = $this->registry->resolve(self::DOMAIN);

        if ($definition instanceof QuoteScopedTableDefinition && ($state['work_order_type'] ?? null) !== null) {
            $definition->scopeToWorkOrderType(WorkOrderType::tryFrom((string) $state['work_order_type']));
        }

        if ($definition instanceof ProductCategoryScopable && ($state['productCategoryBranchId'] ?? null) !== null) {
            $definition->scopeToProductCategoryBranch((int) $state['productCategoryBranchId']);
        }

        if ($definition instanceof FilterScopedAttributeColumns) {
            $definition->scopeAttributeColumnsForRows(is_array($state['advancedFilters'] ?? null) ? $state['advancedFilters'] : []);
        }

        return $definition;
    }
}
