<?php

declare(strict_types=1);

namespace App\Tables\WorkOrders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The `registry` (Anagrafica) column of the `work-orders` grid: a work order
 * has no `registry_id` of its own, so the client is reached through
 * `work_orders.quote_id` -> `quotes.opportunity_id` ->
 * `opportunities.registry_id` — the same chain WorkOrderResource and the
 * Contracts grid (ContractRelationColumns) already project. Read-only: the
 * form never edits it, it follows the linked quote. Every hop is NOT NULL, so
 * a mono-offer work order always has a registry and the set filter has no
 * blank entry. A multi-offer commessa (spec 0267, `quote_id` null) is matched
 * and listed through the offers of its lines; one born without an offer
 * (spec 0431) through its own `registry_id`.
 *
 * A `set` filter on `registries.name` via `whereHas` with BOUND values, a
 * correlated-subquery sort (never a row-multiplying JOIN) and Excel-like
 * distinct values scoped by every other active filter (spec 0004/0005).
 * Split out of WorkOrderDerivedColumns (file-size split, engineering.md §6).
 */
final class WorkOrderRegistryColumn
{
    public const string COLUMN = 'registry';

    private const string RELATION_PATH = 'quote.opportunity.registry';

    private const string LINES_RELATION_PATH = 'quoteLines.quote.opportunity.registry';

    /** Spec 0431: the own client of a commessa born without an offer. */
    private const string OWN_RELATION_PATH = 'registry';

    private const string LABEL_COLUMN = 'name';

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, array $filter): void
    {
        $values = $this->setFilterValues($filter);

        if ($values === []) {
            return;
        }

        $constrain = static function (Builder $registryQuery) use ($values): void {
            $registryQuery->whereIn(self::LABEL_COLUMN, $values);
        };

        // Spec 0267, D-8: a multi-offer commessa is found through its lines' offers.
        $query->where(static function (Builder $scope) use ($constrain): void {
            $scope->whereHas(self::RELATION_PATH, $constrain)
                ->orWhereHas(self::LINES_RELATION_PATH, $constrain)
                ->orWhereHas(self::OWN_RELATION_PATH, $constrain);
        });
    }

    /**
     * Quick-search on the client's name, OR-ed into the engine's search group:
     * like the filter, a multi-offer commessa is reached through its lines' offers.
     *
     * @param  Builder<Model>  $query
     */
    public function applySearch(Builder $query, string $pattern): void
    {
        $constrain = static function (Builder $registryQuery) use ($pattern): void {
            $registryQuery->where(self::LABEL_COLUMN, 'like', $pattern);
        };

        $query->orWhereHas(self::RELATION_PATH, $constrain)
            ->orWhereHas(self::LINES_RELATION_PATH, $constrain)
            ->orWhereHas(self::OWN_RELATION_PATH, $constrain);
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $direction): void
    {
        // Spec 0431: the offer's client, else the commessa's own (only one of the two exists).
        $offerClient = DB::table('registries')
            ->select('registries.'.self::LABEL_COLUMN)
            ->join('opportunities', 'opportunities.registry_id', '=', 'registries.id')
            ->join('quotes', 'quotes.opportunity_id', '=', 'opportunities.id')
            ->whereColumn('quotes.id', 'work_orders.quote_id')
            ->limit(1);
        $ownClient = DB::table('registries')
            ->select('registries.'.self::LABEL_COLUMN)
            ->whereColumn('registries.id', 'work_orders.registry_id')
            ->limit(1);

        $query->orderBy(
            DB::query()->selectRaw('COALESCE(('.$offerClient->toSql().'), ('.$ownClient->toSql().'))', [...$offerClient->getBindings(), ...$ownClient->getBindings()]),
            $direction,
        );
    }

    /**
     * Distinct registry names among the work orders matching $query.
     *
     * Two steps on purpose: embedding $query (visibility included) three
     * times as `IN (...) OR IN (...)` subqueries made MySQL re-evaluate it
     * and hit the 25 s statement timeout in production, so the filter
     * returned nothing. Reading the matching commesse once keeps it under a second.
     *
     * @param  Builder<Model>  $query
     * @return array<int, string>
     */
    public function distinctValues(?string $search, Builder $query, int $limit): array
    {
        // Step 1: the matching commesse, read once
        $workOrders = (clone $query)->reorder()
            ->select(['work_orders.id', 'work_orders.quote_id', 'work_orders.registry_id'])
            ->toBase()
            ->get();

        if ($workOrders->isEmpty()) {
            return [];
        }

        // Step 2: their clients' names, driven by the client ids
        return DB::query()
            ->fromSub($this->registryIds($workOrders), 'client_ids')
            ->join('registries', 'registries.id', '=', 'client_ids.registry_id')
            ->when($search !== null && $search !== '', function (QueryBuilder $builder) use ($search): void {
                $builder->where('registries.'.self::LABEL_COLUMN, 'like', '%'.$this->escapeLike($search).'%');
            })
            ->distinct()
            ->orderBy('registries.'.self::LABEL_COLUMN)
            ->limit($limit)
            ->pluck('registries.'.self::LABEL_COLUMN)
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();
    }

    /**
     * The client of each commessa: through its offer, through its lines'
     * offers (spec 0267, multi-offer) or its own (spec 0431, born without an offer).
     *
     * @param  Collection<int, object{id: int, quote_id: int|null, registry_id: int|null}>  $workOrders
     */
    private function registryIds(Collection $workOrders): QueryBuilder
    {
        $quoteIds = $workOrders->pluck('quote_id')->filter()->unique()->values()->all();
        $ownRegistryIds = $workOrders->pluck('registry_id')->filter()->unique()->values()->all();

        $registryIds = DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->join('quotes', 'quotes.id', '=', 'quote_lines.quote_id')
            ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
            ->whereIntegerInRaw('quote_line_work_order.work_order_id', $workOrders->pluck('id')->all())
            ->select('opportunities.registry_id');

        if ($quoteIds !== []) {
            $registryIds->union(DB::table('quotes')
                ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
                ->whereIntegerInRaw('quotes.id', $quoteIds)
                ->select('opportunities.registry_id'));
        }

        if ($ownRegistryIds !== []) {
            $registryIds->union(DB::table('registries')->whereIntegerInRaw('id', $ownRegistryIds)->select('id'));
        }

        return $registryIds;
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, string>
     */
    private function setFilterValues(array $filter): array
    {
        $values = $filter['values'] ?? null;

        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter($values, static fn ($value): bool => is_string($value) && $value !== ''));
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
