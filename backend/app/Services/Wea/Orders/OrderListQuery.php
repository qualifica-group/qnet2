<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\WorkOrder;
use App\Services\ManagementControl\WorkOrderReferenceQuote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The page query of `GET /api/wea/orders` (spec 0464): the commesse of qnet-2 filtered like the
 * legacy `applyCommonFilters`, ordered by `work_orders.id` desc unless a legacy sort key
 * says otherwise. Customer, company and sites come from the reference offer (or, for a commessa
 * born without an offer, from its own columns), as everywhere else in qnet-2.
 */
final class OrderListQuery
{
    private const string CUSTOMER_ID = 'COALESCE(work_orders.registry_id, opportunities.registry_id)';

    /** @var array<string, string> legacy `sort_by` key => qnet-2 column (allow-list: never the raw input) */
    private const array SORT_COLUMNS = [
        'orders.id' => 'work_orders.id',
        'id' => 'work_orders.id',
        'orders.title' => 'work_orders.title',
        'title' => 'work_orders.title',
        'orders.datestart' => 'work_orders.start_date',
        'datestart' => 'work_orders.start_date',
        'orders.recall_date' => 'work_orders.callback_date',
        'recall_date' => 'work_orders.callback_date',
    ];

    public function __construct(
        private readonly ServiceCodeResolver $services,
        private readonly ConsultancyStatusLabels $consultancy,
    ) {}

    /**
     * @return list<string>
     */
    public static function sortKeys(): array
    {
        return array_keys(self::SORT_COLUMNS);
    }

    /**
     * @param  array<string, mixed>  $filters  validated OrderIndexRequest input
     * @return Builder<WorkOrder>
     */
    public function build(array $filters): Builder
    {
        $query = WorkOrder::query()->select('work_orders.*');

        WorkOrderReferenceQuote::join($query->getQuery());
        $query->leftJoin('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id');

        $this->applyFilters($query, $filters);

        return $query;
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @param  array<string, mixed>  $filters
     */
    public function sort(Builder $query, array $filters): void
    {
        $column = self::SORT_COLUMNS[$filters['sort_by'] ?? 'orders.id'];
        $direction = ($filters['sort_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($column, $direction);

        if ($column !== 'work_orders.id') {
            $query->orderBy('work_orders.id', 'desc');
        }
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        // Step 1: own columns (status, title, start month)
        $this->applyOwnColumns($query, $filters);

        // Step 2: the service sold on a revenue line, and the consultancy status
        if (! empty($filters['filter_service'])) {
            $this->services->constrain($query->getQuery(), (int) $filters['filter_service']);
        }

        if (! empty($filters['filter_status_consulenza'])) {
            $this->consultancyStatus($query, (string) $filters['filter_status_consulenza']);
        }

        // Step 3: people and the legacy ids of customer, company, business unit and site
        if (! empty($filters['filter_user'])) {
            $this->user($query, (int) $filters['filter_user']);
        }

        $this->legacyId($query, self::CUSTOMER_ID, 'registries', $filters['customer_id'] ?? null);
        $this->legacyId($query, WorkOrderReferenceQuote::COMPANY_SITE_ID, 'company_sites', $filters['business_unit_id'] ?? null);
        $this->legacyId($query, WorkOrderReferenceQuote::COMPANY_ID, 'companies', $filters['societa_aziendale_id'] ?? null);
        $this->legacyId($query, WorkOrderReferenceQuote::OPERATIONAL_SITE_ID, 'operational_sites', $filters['sede_operativa_id'] ?? null);
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyOwnColumns(Builder $query, array $filters): void
    {
        $phase = isset($filters['status']) ? LegacyOrderStatus::phase((int) $filters['status']) : null;

        if ($phase !== null) {
            $query->where('work_orders.work_phase', $phase->value);
        }

        if (! empty($filters['search'])) {
            $query->where('work_orders.title', 'like', '%'.trim((string) $filters['search']).'%');
        }

        if (! empty($filters['month'])) {
            $from = Carbon::createFromDate(null, (int) $filters['month'], 1)->startOfMonth();
            $query->whereBetween('work_orders.start_date', [$from->toDateString(), $from->copy()->endOfMonth()->toDateString()]);
        }
    }

    /**
     * The legacy `orderisos.stato_consulenza`: the value of any `stato_consulenza*` attribute.
     *
     * @param  Builder<WorkOrder>  $query
     */
    private function consultancyStatus(Builder $query, string $status): void
    {
        $codes = $this->consultancy->attributeCodes();

        if ($codes === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $any) use ($codes, $status): void {
            foreach ($codes as $code) {
                $any->orWhereIn('work_orders.attribute_values->'.$code, [$status, (int) $status]);
            }
        });
    }

    /**
     * The legacy `responsabile_services` / `partecipant_services` of a user (by legacy user id).
     *
     * @param  Builder<WorkOrder>  $query
     */
    private function user(Builder $query, int $legacyUserId): void
    {
        $query->where(function (Builder $people) use ($legacyUserId): void {
            foreach (['work_order_supervisor', 'work_order_participant'] as $pivot) {
                $people->orWhereRaw(
                    "EXISTS (SELECT 1 FROM {$pivot} INNER JOIN users ON users.id = {$pivot}.user_id WHERE {$pivot}.work_order_id = work_orders.id AND users.old_id = ?)",
                    [$legacyUserId],
                );
            }
        });
    }

    /**
     * Keeps the commesse whose `$expression` (constant SQL text) is the record with that legacy id.
     *
     * @param  Builder<WorkOrder>  $query
     */
    private function legacyId(Builder $query, string $expression, string $table, mixed $legacyId): void
    {
        if (empty($legacyId)) {
            return;
        }

        $query->whereRaw("{$expression} IN (SELECT id FROM {$table} WHERE old_id = ?)", [(int) $legacyId]);
    }
}
