<?php

declare(strict_types=1);

namespace App\Tables\Shared;

use App\Models\OpportunityProductLine;
use App\Models\Quote;
use App\Tables\Concerns\HandlesBlankSetFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The "Funzione aziendale" of an Offerta (spec 0447, D-2): the distinct
 * business functions of its opportunity's product lines, the legacy "Funzione
 * Aziendale" the Commessa detail already shows. Every method works on a
 * `quotes` query; the grids that reach the offer through a FK wrap it
 * (QuoteOrganizationColumns). Not sortable: one row holds many values.
 * The function of a line is computed from its category (spec 0446): it is
 * not a relation, so filter and values go through the category
 * (ProductLineBusinessFunctionFilter), never `whereHas('...businessFunction')`.
 */
final class QuoteBusinessFunctionColumn
{
    use HandlesBlankSetFilter;

    public const string COLUMN_ID = 'business_function';

    /** The quote relation project() reads (each line's function is computed from its category). */
    public const string RELATION = 'opportunity.productLines';

    /** Caps the WHERE IN cardinality of the set filter (defence in depth). */
    private const int MAX_FILTER_VALUES = 200;

    private const string SEPARATOR = ', ';

    public function __construct(private readonly ProductLineBusinessFunctionFilter $functionFilter) {}

    /** Needs RELATION eager-loaded on the quote. */
    public static function project(?Quote $quote): ?string
    {
        $names = $quote?->opportunity?->productLines
            ->map(static fn (OpportunityProductLine $line): ?string => $line->businessFunction?->name)
            ->filter()
            ->unique();

        return $names === null || $names->isEmpty() ? null : $names->implode(self::SEPARATOR);
    }

    /**
     * @param  Builder<Model>  $quotes
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $quotes, array $filter): void
    {
        $values = array_slice(array_values(array_filter(
            is_array($filter['values'] ?? null) ? $filter['values'] : [],
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        )), 0, self::MAX_FILTER_VALUES);

        $this->functionFilter->whereFunctionNames($quotes, self::RELATION, $values, $this->matchesBlankEntry($filter));
    }

    /**
     * Distinct function names among the quotes matching $quotes, plus the
     * blank entry when some of them have none.
     *
     * @param  Builder<Model>  $quotes
     * @return array<int, string|null>
     */
    public function distinctValues(Builder $quotes, ?string $search, int $limit): array
    {
        $values = $this->functionFilter->distinctNames(
            $search,
            $limit,
            DB::table('opportunity_product_lines')->whereIn('opportunity_id', (clone $quotes)->select('quotes.opportunity_id')),
        );

        return $this->withBlankEntry($values, $search, fn (): bool => $this->functionFilter->hasRecordWithoutFunction($quotes, self::RELATION));
    }
}
