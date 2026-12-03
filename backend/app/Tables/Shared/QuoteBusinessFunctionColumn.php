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
 */
final class QuoteBusinessFunctionColumn
{
    use HandlesBlankSetFilter;

    public const string COLUMN_ID = 'business_function';

    /** The quote relation project() reads; also the filter's `whereHas` path. */
    public const string RELATION = 'opportunity.productLines.businessFunction';

    /** Caps the WHERE IN cardinality of the set filter (defence in depth). */
    private const int MAX_FILTER_VALUES = 200;

    private const string SEPARATOR = ', ';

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
        $matchesBlank = $this->matchesBlankEntry($filter);

        if ($values === [] && ! $matchesBlank) {
            return;
        }

        $quotes->where(static function (Builder $group) use ($values, $matchesBlank): void {
            if ($values !== []) {
                $group->whereHas(self::RELATION, static function (Builder $functions) use ($values): void {
                    $functions->whereIn('name', $values);
                });
            }

            if ($matchesBlank) {
                $group->orWhereDoesntHave(self::RELATION);
            }
        });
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
        $values = DB::table('opportunity_product_lines')
            ->join('business_functions', 'business_functions.id', '=', 'opportunity_product_lines.business_function_id')
            ->whereIn('opportunity_product_lines.opportunity_id', (clone $quotes)->select('quotes.opportunity_id'))
            ->when($search !== null && $search !== '', static function ($builder) use ($search): void {
                $builder->where('business_functions.name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%');
            })
            ->distinct()
            ->orderBy('business_functions.name')
            ->limit($limit)
            ->pluck('business_functions.name')
            ->map(static fn (mixed $name): string => (string) $name)
            ->all();

        return $this->withBlankEntry($values, $search, static fn (): bool => (clone $quotes)->whereDoesntHave(self::RELATION)->exists());
    }
}
