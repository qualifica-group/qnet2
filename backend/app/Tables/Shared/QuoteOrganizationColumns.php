<?php

declare(strict_types=1);

namespace App\Tables\Shared;

use App\Models\OperationalSite;
use App\Models\Quote;
use App\Support\OperationalSiteLabel;
use App\Tables\Concerns\HandlesBlankSetFilter;
use App\Tables\Quotes\QuoteRelationColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Società, Sede, Sede operativa and Funzione aziendale (spec 0447) on a grid
 * whose rows reach their Offerta through a `quote_id` FK — Contratti and
 * Commesse (the offer's primary quote, as the Commessa detail shows it, D-1).
 * Read-only, visible by default, appended to the catalogue (D-3).
 *
 * Each operation is the Offerte grid's own one, run on the row's quote: the
 * filter wraps it in `whereHas('quote')`, the distinct values run it on the
 * scoped rows' quotes. Sorting is a correlated subquery through `quotes`
 * (the Offerte grid orders on its own columns, so nothing to reuse there).
 */
final class QuoteOrganizationColumns
{
    use HandlesBlankSetFilter;

    /** Eager loads, relative to the grid's row, that project() reads. */
    public const array EAGER_LOADS = [
        'quote.company',
        'quote.companySite',
        // The site has no name: its label is the primary address + city.
        'quote.operationalSite.addresses.city',
        'quote.'.QuoteBusinessFunctionColumn::RELATION,
    ];

    private const string QUOTE_RELATION = 'quote';

    private const string QUOTE_FK = 'quote_id';

    private const string OPERATIONAL_SITE = 'operational_site';

    /** Column id -> label key suffix, in catalogue order. */
    private const array LABELS = [
        'company' => 'company',
        'company_site' => 'companySite',
        self::OPERATIONAL_SITE => 'operationalSite',
        QuoteBusinessFunctionColumn::COLUMN_ID => 'businessFunction',
    ];

    /** The two label-named relations: [related table, FK on `quotes`, label column]. */
    private const array LABELLED_RELATIONS = [
        'company' => ['table' => 'companies', 'fk' => 'company_id', 'label' => 'denomination'],
        'company_site' => ['table' => 'company_sites', 'fk' => 'company_site_id', 'label' => 'name'],
    ];

    /** Caps the WHERE IN cardinality of the set filter (defence in depth). */
    private const int MAX_FILTER_VALUES = 200;

    public function __construct(
        private readonly QuoteRelationColumns $quoteRelationColumns,
        private readonly OperationalSiteColumn $operationalSiteColumn,
        private readonly QuoteBusinessFunctionColumn $businessFunctionColumn,
    ) {}

    /**
     * @param  string  $labelPrefix  the domain's i18n namespace, e.g. `contracts.columns`
     * @return array<int, array<string, mixed>>
     */
    public static function columns(string $labelPrefix): array
    {
        return array_map(static fn (string $id): array => [
            'id' => $id,
            'label' => "{$labelPrefix}.".self::LABELS[$id],
            'type' => 'text',
            'visible' => true,
            'sortable' => $id !== QuoteBusinessFunctionColumn::COLUMN_ID,
            'filterable' => true,
            'filterType' => 'set',
        ], array_keys(self::LABELS));
    }

    /**
     * @return array<int, array{columnId: string, type: string}>
     */
    public static function filters(): array
    {
        return array_map(static fn (string $id): array => ['columnId' => $id, 'type' => 'set'], array_keys(self::LABELS));
    }

    /**
     * @return array<string, mixed>
     */
    public static function project(?Quote $quote): array
    {
        return [
            'company' => $quote?->company === null ? null : ['id' => $quote->company->id, 'name' => $quote->company->denomination],
            'company_site' => $quote?->companySite === null ? null : ['id' => $quote->companySite->id, 'name' => $quote->companySite->name],
            self::OPERATIONAL_SITE => OperationalSiteLabel::summarize($quote?->operationalSite),
            QuoteBusinessFunctionColumn::COLUMN_ID => QuoteBusinessFunctionColumn::project($quote),
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, string $columnId, array $filter): bool
    {
        if (! array_key_exists($columnId, self::LABELS)) {
            return false;
        }

        $query->whereHas(self::QUOTE_RELATION, function (Builder $quotes) use ($columnId, $filter): void {
            match ($columnId) {
                self::OPERATIONAL_SITE => $this->operationalSiteColumn->applyFilter(
                    $quotes,
                    'operationalSite',
                    $this->filterValues($filter),
                    $this->matchesBlankEntry($filter),
                ),
                QuoteBusinessFunctionColumn::COLUMN_ID => $this->businessFunctionColumn->applyFilter($quotes, $filter),
                default => $this->quoteRelationColumns->applyFilter($quotes, $columnId, $filter),
            };
        });

        return true;
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applySort(Builder $query, string $columnId, string $direction): bool
    {
        $subquery = match (true) {
            $columnId === self::OPERATIONAL_SITE => $this->operationalSiteLabelQuery(),
            array_key_exists($columnId, self::LABELLED_RELATIONS) => $this->relationLabelQuery(self::LABELLED_RELATIONS[$columnId]),
            default => null,
        };

        if ($subquery === null) {
            return false;
        }

        $query->orderBy($subquery->whereColumn('quotes.id', $query->qualifyColumn(self::QUOTE_FK))->limit(1), $direction);

        return true;
    }

    /**
     * Excel-like distinct values among the quotes of the rows matching $query.
     *
     * @param  Builder<Model>  $query
     * @return array<int, string|null>|null
     */
    public function distinctValues(Builder $query, string $columnId, ?string $search, int $limit): ?array
    {
        if (! array_key_exists($columnId, self::LABELS)) {
            return null;
        }

        $quotes = Quote::query()->whereIn('quotes.id', (clone $query)->select($query->qualifyColumn(self::QUOTE_FK)));

        return match ($columnId) {
            self::OPERATIONAL_SITE => $this->operationalSiteColumn->distinctValues($quotes, 'operational_site_id', 'operationalSite', $search, $limit),
            QuoteBusinessFunctionColumn::COLUMN_ID => $this->businessFunctionColumn->distinctValues($quotes, $search, $limit),
            default => $this->quoteRelationColumns->distinctValues($columnId, $search, $quotes, $limit),
        };
    }

    /**
     * @param  array{table: string, fk: string, label: string}  $config
     */
    private function relationLabelQuery(array $config): QueryBuilder
    {
        return DB::table('quotes')
            ->leftJoin($config['table'], "{$config['table']}.id", '=', "quotes.{$config['fk']}")
            ->select("{$config['table']}.{$config['label']}");
    }

    /** The site's primary address `line1`, the key its filter and values use too. */
    private function operationalSiteLabelQuery(): QueryBuilder
    {
        return DB::table('quotes')
            ->leftJoin('addresses', static function (JoinClause $join): void {
                $join->on('addresses.addressable_id', '=', 'quotes.operational_site_id')
                    ->where('addresses.addressable_type', (new OperationalSite)->getMorphClass())
                    ->where('addresses.is_primary', true);
            })
            ->select('addresses.line1');
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, string>
     */
    private function filterValues(array $filter): array
    {
        $values = is_array($filter['values'] ?? null) ? $filter['values'] : [];

        return array_slice(array_values(array_filter(
            $values,
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        )), 0, self::MAX_FILTER_VALUES);
    }
}
