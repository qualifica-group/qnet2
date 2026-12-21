<?php

declare(strict_types=1);

namespace App\Tables\WorkOrders;

use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\WorkOrder;
use App\Services\Table\FilterApplier;
use App\Services\WorkOrders\WorkOrderStatusResolver;
use App\Tables\Concerns\HandlesBlankSetFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The derived-column machinery for the `work-orders` domain (spec 0093),
 * extracted out of WorkOrdersTableDefinition (file-size split,
 * engineering.md §6): `contract_number`/`quote` (D-2, plain `quotes.code`/
 * `quotes.title` scalars reached via the `quote` relation), `status` (the
 * persisted working phase, spec 0395, delegated to WorkOrderWorkPhaseColumn
 * so the badge, the filter and the tabs can never disagree), `is_force_closed` (a real boolean column
 * rendered as `badge`+`set`, D-4) and `type` (a real WorkOrderType-cast
 * column, D-10) and `supervisors`/`participants` (spec 0096 D-7, the
 * Responsabili and the Partecipanti reached through their pivots — to-many
 * columns rendered as an avatar stack, not sortable, `set`-filtered via
 * whereHas, exactly like QuoteRelationColumns' own `managers`). `registry` (the Anagrafica,
 * reached through `quote.opportunity`) is delegated to
 * WorkOrderRegistryColumn, `commercial`/`commercial_partner`/`reporter` (the
 * offer's Referents) to WorkOrderOfferReferentColumns, `contract_expiry_date` (the Contratto's own
 * `expiry_date`) to WorkOrderContractExpiryColumn.
 *
 * Every column id reaching this class comes from the definition's own static
 * catalogue (WorkOrderColumnCatalog) — never client input.
 */
final class WorkOrderDerivedColumns
{
    use HandlesBlankSetFilter;

    private const string CONTRACT_NUMBER_COLUMN = 'contract_number';

    private const string QUOTE_COLUMN = 'quote';

    private const string TYPE_COLUMN = 'type';

    private const string IS_FORCE_CLOSED_COLUMN = 'is_force_closed';

    private const string COMPLETION_PERCENTAGE_COLUMN = 'completion_percentage';

    private const string COMPLETION_TABLE = 'completion';

    private const string SUPERVISORS_COLUMN = 'supervisors';

    private const string PARTICIPANTS_COLUMN = 'participants';

    /** The to-many team columns (spec 0096, D-7): column id, also the relation name => pivot table. */
    private const array TEAM_PIVOTS = [
        self::SUPERVISORS_COLUMN => 'work_order_supervisor',
        self::PARTICIPANTS_COLUMN => 'work_order_participant',
    ];

    private const string USERS_TABLE = 'users';

    private const string USER_LABEL_COLUMN = 'name';

    /** `work_orders.quote_id` -> `quotes` column, keyed by the public column id. */
    private const array QUOTE_SCALAR_COLUMNS = [
        self::CONTRACT_NUMBER_COLUMN => 'code',
        self::QUOTE_COLUMN => 'title',
    ];

    public function __construct(
        private readonly FilterApplier $filterApplier,
        private readonly WorkOrderRegistryColumn $registryColumn,
        private readonly WorkOrderOfferReferentColumns $offerReferentColumns,
        private readonly WorkOrderContractExpiryColumn $contractExpiryColumn,
        private readonly WorkOrderRenewalColumn $renewalColumn,
        private readonly WorkOrderWorkflowStatusColumn $workflowStatusColumn,
        private readonly WorkOrderWorkPhaseColumn $workPhaseColumn,
        private readonly WorkOrderProformaStatusColumn $proformaStatusColumn,
        private readonly WorkOrderLinePaymentStatusColumn $linePaymentStatusColumn,
        private readonly WorkOrderAmountColumns $amountColumns,
        private readonly WorkOrderLastNoteColumns $lastNoteColumns,
        private readonly WorkOrderPhaseDateColumns $phaseDateColumns,
        private readonly WorkOrderStatusResolver $statusResolver,
    ) {}

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $columnConfig, array $filter): bool
    {
        if ($columnId === WorkOrderWorkPhaseColumn::COLUMN) {
            $this->workPhaseColumn->applyFilter($query, $this->setFilterValues($filter));

            return true;
        }

        if ($columnId === WorkOrderProformaStatusColumn::COLUMN) {
            $this->proformaStatusColumn->applyFilter($query, $this->setFilterValues($filter));

            return true;
        }

        if ($columnId === WorkOrderLinePaymentStatusColumn::COLUMN) {
            $this->linePaymentStatusColumn->applyFilter($query, $filter);

            return true;
        }

        if (WorkOrderAmountColumns::handles($columnId)) {
            $this->amountColumns->applyFilter($query, $columnId, $columnConfig, $filter);

            return true;
        }

        if (WorkOrderLastNoteColumns::handles($columnId)) {
            $this->lastNoteColumns->applyFilter($query, $columnId, $columnConfig, $filter);

            return true;
        }

        if (WorkOrderPhaseDateColumns::handles($columnId)) {
            $this->phaseDateColumns->applyFilter($query, $columnId, $columnConfig, $filter);

            return true;
        }

        if ($columnId === self::COMPLETION_PERCENTAGE_COLUMN) {
            $this->applyCompletionFilter($query, $columnConfig, $filter);

            return true;
        }

        if ($columnId === self::IS_FORCE_CLOSED_COLUMN) {
            $this->applyIsForceClosedFilter($query, $this->setFilterValues($filter));

            return true;
        }

        if (array_key_exists($columnId, self::TEAM_PIVOTS)) {
            $this->applyTeamFilter($query, $columnId, $this->setFilterValues($filter), $this->matchesBlankEntry($filter));

            return true;
        }

        if ($columnId === WorkOrderRegistryColumn::COLUMN) {
            $this->registryColumn->applyFilter($query, $filter);

            return true;
        }

        if (WorkOrderOfferReferentColumns::handles($columnId)) {
            $this->offerReferentColumns->applyFilter($query, $columnId, $filter);

            return true;
        }

        if ($columnId === WorkOrderContractExpiryColumn::COLUMN) {
            $this->contractExpiryColumn->applyFilter($query, $columnConfig, $filter);

            return true;
        }

        if ($columnId === WorkOrderRenewalColumn::COLUMN) {
            $this->renewalColumn->applyFilter($query, $columnConfig, $filter);

            return true;
        }

        if ($columnId === WorkOrderWorkflowStatusColumn::COLUMN) {
            $this->workflowStatusColumn->applyFilter($query, $filter);

            return true;
        }

        $quoteColumn = self::QUOTE_SCALAR_COLUMNS[$columnId] ?? null;

        if ($quoteColumn === null) {
            return false;
        }

        // Spec 0267, D-8: a multi-offer commessa has no `quote_id`; it is found
        // through the offers of its lines.
        $query->where(function (Builder $scope) use ($quoteColumn, $columnConfig, $filter): void {
            $scope->whereHas('quote', function (Builder $quoteQuery) use ($quoteColumn, $columnConfig, $filter): void {
                $this->filterApplier->apply($quoteQuery, $quoteColumn, $columnConfig, $filter);
            })->orWhereHas('quoteLines.quote', function (Builder $quoteQuery) use ($quoteColumn, $columnConfig, $filter): void {
                $this->filterApplier->apply($quoteQuery, $quoteColumn, $columnConfig, $filter);
            });
        });

        return true;
    }

    /**
     * `set` filter on the team members' own `users.name`, via `whereHas`
     * with BOUND values — never a raw fragment built from client input
     * (backend.md §8). Matches a commessa when ANY of the members is
     * among the picked names, the same semantics the Offerta's `managers`
     * column already has. The relation comes from the static catalogue,
     * never from the request.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $values
     */
    private function applyTeamFilter(Builder $query, string $relation, array $values, bool $matchesBlank): void
    {
        if ($values === [] && ! $matchesBlank) {
            return;
        }

        $query->where(static function (Builder $group) use ($relation, $values, $matchesBlank): void {
            if ($values !== []) {
                $group->whereHas($relation, static function (Builder $userQuery) use ($values): void {
                    $userQuery->whereIn(self::USER_LABEL_COLUMN, $values);
                });
            }

            // The blank entry ("(Vuoti)"): the commesse with nobody in that role.
            if ($matchesBlank) {
                $group->orWhereDoesntHave($relation);
            }
        });
    }

    /**
     * ORDER BY `quotes.code`/`quotes.title` via a correlated subquery — never
     * a row-multiplying JOIN on the main query. `supervisors`/`participants`
     * never reach here: a to-many has no single sort key, so the catalogue
     * declares them `sortable: false`. `status`/`is_force_closed`/
     * `type` never reach here: `status` is not sortable (excluded from the
     * whitelist upstream) and the other two are real columns, sorted by the
     * generic engine's plain ORDER BY.
     *
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $columnId, string $direction): bool
    {
        if ($columnId === WorkOrderProformaStatusColumn::COLUMN) {
            $this->proformaStatusColumn->applySort($query, $direction);

            return true;
        }

        if (WorkOrderAmountColumns::handles($columnId)) {
            $this->amountColumns->applySort($query, $columnId, $direction);

            return true;
        }

        if (WorkOrderLastNoteColumns::handles($columnId)) {
            $this->lastNoteColumns->applySort($query, $columnId, $direction);

            return true;
        }

        if (WorkOrderPhaseDateColumns::handles($columnId)) {
            $this->phaseDateColumns->applySort($query, $columnId, $direction);

            return true;
        }

        if ($columnId === WorkOrderRegistryColumn::COLUMN) {
            $this->registryColumn->applySort($query, $direction);

            return true;
        }

        if (WorkOrderOfferReferentColumns::handles($columnId)) {
            $this->offerReferentColumns->applySort($query, $columnId, $direction);

            return true;
        }

        if ($columnId === WorkOrderContractExpiryColumn::COLUMN) {
            $this->contractExpiryColumn->applySort($query, $direction);

            return true;
        }

        if ($columnId === WorkOrderRenewalColumn::COLUMN) {
            $this->renewalColumn->applySort($query, $direction);

            return true;
        }

        if ($columnId === WorkOrderWorkflowStatusColumn::COLUMN) {
            $this->workflowStatusColumn->applySort($query, $direction);

            return true;
        }

        $quoteColumn = self::QUOTE_SCALAR_COLUMNS[$columnId] ?? null;

        if ($quoteColumn === null) {
            return false;
        }

        $query->orderBy($this->quoteScalarSubquery($quoteColumn), $direction);

        return true;
    }

    /**
     * Excel-like distinct values (spec 0004/0005): the FULL declared value
     * set for `type`/`status`/`is_force_closed` — every valid option the set
     * filter can ever match, not merely the ones PRESENT in the current
     * data (a work order of a type/status with zero current rows must stay
     * pickable). Each returns `array<int, string>` of RAW values (mirrors
     * `OpportunityStatusColumn`/`ContractsTableDefinition::alertDistinctValues`),
     * the same contract `DistinctValuesResult::$values` declares: the
     * frontend re-derives each checkbox's LABEL client-side via the
     * column's own `enumKey` (WorkOrdersTableDefinition::enumKeyFor()) —
     * this endpoint is not the place for the richer `EnumMeta` shape
     * (`badges`/`config.form_enums` already carry that, a different
     * contract). `contract_number`/`quote` declare `hasFilterValues: false`
     * (WorkOrderColumnCatalog), so this is never reached for them.
     *
     * @return array<int, string|null>|null
     */
    public function distinctValues(string $columnId, ?string $search, Builder $query, int $limit): ?array
    {
        if (WorkOrderOfferReferentColumns::handles($columnId)) {
            return $this->offerReferentColumns->distinctValues($columnId, $search, $query, $limit);
        }

        return match ($columnId) {
            self::TYPE_COLUMN => $this->filterOptions($search, WorkOrderType::values()),
            self::IS_FORCE_CLOSED_COLUMN => $this->filterOptions($search, ['true', 'false']),
            WorkOrderWorkPhaseColumn::COLUMN => $this->filterOptions($search, WorkOrderWorkPhase::values()),
            WorkOrderProformaStatusColumn::COLUMN => $this->filterOptions($search, WorkOrderProformaStatusColumn::values()),
            self::SUPERVISORS_COLUMN, self::PARTICIPANTS_COLUMN => $this->withBlankEntry(
                $this->distinctTeamNames(self::TEAM_PIVOTS[$columnId], $search, $query, $limit),
                $search,
                fn (): bool => (clone $query)->whereDoesntHave($columnId)->exists(),
            ),
            WorkOrderRegistryColumn::COLUMN => $this->registryColumn->distinctValues($search, $query, $limit),
            WorkOrderWorkflowStatusColumn::COLUMN => $this->workflowStatusColumn->distinctValues($search, $query, $limit),
            WorkOrderLinePaymentStatusColumn::COLUMN => $this->linePaymentStatusColumn->distinctValues($search, $query, $limit),
            default => null,
        };
    }

    /**
     * Distinct team-member names among the work orders matching $query —
     * scoped by every OTHER active filter (Excel-like distinct values, spec
     * 0004/0005), unlike the enum columns above which list their full
     * declared set. Mirrors QuoteRelationColumns::distinctManagerNames(), a
     * join through the pivot rather than a subquery on an own FK.
     *
     * @param  Builder<Model>  $query
     * @return array<int, string>
     */
    private function distinctTeamNames(string $pivot, ?string $search, Builder $query, int $limit): array
    {
        $workOrderIds = (clone $query)->select('work_orders.id');

        return DB::table(self::USERS_TABLE)
            ->join($pivot, $pivot.'.user_id', '=', self::USERS_TABLE.'.id')
            ->whereIn($pivot.'.work_order_id', $workOrderIds)
            ->when($search !== null && $search !== '', function ($builder) use ($search): void {
                $builder->where(self::USERS_TABLE.'.'.self::USER_LABEL_COLUMN, 'like', '%'.$this->escapeLike($search).'%');
            })
            ->distinct()
            ->orderBy(self::USERS_TABLE.'.'.self::USER_LABEL_COLUMN)
            ->limit($limit)
            ->pluck(self::USERS_TABLE.'.'.self::USER_LABEL_COLUMN)
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();
    }

    /**
     * Derived quick-search (spec 0009): `contract_number` matches the
     * related quote's own `code`, `registry` the client's name (task 427126).
     * `quote` is deliberately NOT searchable (data_contract).
     *
     * @param  Builder<Model>  $query
     */
    public function applySearch(Builder $query, string $columnId, string $pattern): bool
    {
        if ($columnId === WorkOrderRegistryColumn::COLUMN) {
            $this->registryColumn->applySearch($query, $pattern);

            return true;
        }

        if ($columnId !== self::CONTRACT_NUMBER_COLUMN) {
            return false;
        }

        $query->orWhereHas('quote', function (Builder $quoteQuery) use ($pattern): void {
            $quoteQuery->where('code', 'like', $pattern);
        })->orWhereHas('quoteLines.quote', function (Builder $quoteQuery) use ($pattern): void {
            $quoteQuery->where('code', 'like', $pattern);
        });

        return true;
    }

    /**
     * The completion percentage (spec 0321) filtered by condition on the same
     * SUM the cell shows, through a derived table: the generic engine has no
     * real column to compare.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    private function applyCompletionFilter(Builder $query, array $columnConfig, array $filter): void
    {
        $completions = WorkOrder::query()
            ->fromSub(
                WorkOrder::query()->select('work_orders.id')
                    ->selectSub($this->statusResolver->percentageSubquery(), self::COMPLETION_PERCENTAGE_COLUMN)
                    ->toBase(),
                self::COMPLETION_TABLE,
            )
            ->select(self::COMPLETION_TABLE.'.id');

        $this->filterApplier->apply($completions, self::COMPLETION_TABLE.'.'.self::COMPLETION_PERCENTAGE_COLUMN, $columnConfig, $filter);

        $query->whereIn('work_orders.id', $completions);
    }

    /**
     * `is_force_closed`'s `set` filter carries the STRING values
     * `distinctValues()` handed out ("true"/"false", the declared
     * data_contract shape for a `badge`+`set` column) — never the raw
     * boolean the generic FilterApplier's own `set` branch would compare
     * as-is against the tinyint column. Parsed back to real booleans here.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $values
     */
    private function applyIsForceClosedFilter(Builder $query, array $values): void
    {
        $wantsTrue = in_array('true', $values, true);
        $wantsFalse = in_array('false', $values, true);

        if ($wantsTrue === $wantsFalse) {
            return; // neither requested, or both — no constraint either way.
        }

        $query->where(self::IS_FORCE_CLOSED_COLUMN, $wantsTrue);
    }

    /**
     * @param  array<int, string>  $options
     * @return array<int, string>
     */
    private function filterOptions(?string $search, array $options): array
    {
        if ($search === null || $search === '') {
            return $options;
        }

        return array_values(array_filter($options, static fn (string $option): bool => stripos($option, $search) !== false));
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

    private function quoteScalarSubquery(string $column): QueryBuilder
    {
        return DB::table('quotes')
            ->select($column)
            ->whereColumn('quotes.id', 'work_orders.quote_id')
            ->limit(1);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
