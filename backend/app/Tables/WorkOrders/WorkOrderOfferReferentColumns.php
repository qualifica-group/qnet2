<?php

declare(strict_types=1);

namespace App\Tables\WorkOrders;

use App\Models\Quote;
use App\Models\Referent;
use App\Tables\Quotes\QuoteRelationColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The "Commerciale", "Partner commerciale" and "Segnalatore" columns of the
 * `work-orders` grid (user request 2026-12-04: count the commesse in progress
 * of one commercial): the Referents of the commessa's offer, the same values
 * the Offerte and Contratti grids show. Read-only, they follow the offer.
 *
 * Filter and distinct values are the Offerte grid's own ones, run on the
 * row's quote (as QuoteOrganizationColumns does); the sort is a correlated
 * subquery through `quotes`, never a row-multiplying JOIN.
 */
final class WorkOrderOfferReferentColumns
{
    /** Column id (also the Offerte grid's id) => [Quote relation, FK on `quotes`], in catalogue order. */
    private const array COLUMNS = [
        'commercial' => ['relation' => 'commercial', 'fk' => 'commercial_id'],
        'commercial_partner' => ['relation' => 'commercialPartner', 'fk' => 'commercial_partner_id'],
        'reporter' => ['relation' => 'reporter', 'fk' => 'reporter_id'],
    ];

    /** Eager loads, relative to the work order, that project() reads. */
    public const array EAGER_LOADS = ['quote.commercial', 'quote.commercialPartner', 'quote.reporter'];

    public function __construct(private readonly QuoteRelationColumns $quoteRelationColumns) {}

    public static function handles(string $columnId): bool
    {
        return array_key_exists($columnId, self::COLUMNS);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function columns(): array
    {
        return array_map(static fn (string $id): array => [
            'id' => $id,
            'label' => "workOrders.columns.{$id}",
            'type' => 'text',
            'visible' => true,
            'sortable' => true,
            'filterable' => true,
            'filterType' => 'set',
        ], array_keys(self::COLUMNS));
    }

    /**
     * @return array<int, array{columnId: string, type: string}>
     */
    public static function filters(): array
    {
        return array_map(static fn (string $id): array => ['columnId' => $id, 'type' => 'set'], array_keys(self::COLUMNS));
    }

    /**
     * @return array<string, array{id: int, name: string}|null>
     */
    public static function project(?Quote $quote): array
    {
        return array_map(static function (array $config) use ($quote): ?array {
            $referent = $quote?->{$config['relation']};

            return $referent instanceof Referent ? ['id' => $referent->id, 'name' => $referent->name] : null;
        }, self::COLUMNS);
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $filter): void
    {
        $query->whereHas('quote', function (Builder $quotes) use ($columnId, $filter): void {
            $this->quoteRelationColumns->applyFilter($quotes, $columnId, $filter);
        });
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $columnId, string $direction): void
    {
        $query->orderBy(
            DB::table('quotes')
                ->leftJoin('referents', 'referents.id', '=', 'quotes.'.self::COLUMNS[$columnId]['fk'])
                ->select('referents.name')
                ->whereColumn('quotes.id', 'work_orders.quote_id')
                ->limit(1),
            $direction,
        );
    }

    /**
     * Distinct referent names among the offers of the work orders matching $query.
     *
     * @param  Builder<Model>  $query
     * @return array<int, string|null>|null
     */
    public function distinctValues(string $columnId, ?string $search, Builder $query, int $limit): ?array
    {
        $quotes = Quote::query()->whereIn('quotes.id', (clone $query)->select('work_orders.quote_id'));

        return $this->quoteRelationColumns->distinctValues($columnId, $search, $quotes, $limit);
    }
}
