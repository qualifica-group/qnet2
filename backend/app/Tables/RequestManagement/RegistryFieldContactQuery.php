<?php

declare(strict_types=1);

namespace App\Tables\RequestManagement;

use App\Models\PersonalData;
use App\Models\Registry;
use App\Services\Table\FilterApplier;
use App\Tables\CategoryTabs\LinkedAttributeColumns;
use App\Tables\Concerns\HandlesBlankSetFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Filter, sort and distinct values of the registry-field contact columns
 * (spec 0445, D-4): the same shapes as the client columns
 * (RequestClientColumns), reached through the registry id stored in the
 * field's JSON path instead of the opportunity's client.
 *
 * A linked field (spec 0429) holds its value under one of its codes only (a
 * record carries the fields of its own category), so every code is matched
 * with OR. Codes and fields come from the server-resolved attribute set,
 * values stay bound parameters (backend.md §8).
 */
final class RegistryFieldContactQuery
{
    use HandlesBlankSetFilter;

    private const string VALUES_COLUMN = 'quotes.attribute_values';

    /** @var array<string, string> derived field => personal_data column */
    private const array CARD_FIELDS = ['tax_code' => 'tax_code'];

    private const string CARD_TABLE = 'personal_data';

    private const string CONTACTS_TABLE = 'contacts';

    public function __construct(
        private readonly FilterApplier $filterApplier,
        private readonly LinkedAttributeColumns $linkedColumns,
    ) {}

    /**
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $attributeRow
     * @param  array<string, mixed>  $columnConfig
     * @param  array<string, mixed>  $filter
     */
    public function applyFilter(Builder $query, array $attributeRow, string $field, array $columnConfig, array $filter): void
    {
        $codes = $this->linkedColumns->codes($attributeRow);
        $matching = $this->registryIds($field, function (Builder $valueQuery, string $column) use ($columnConfig, $filter): void {
            $valueQuery->where(fn (Builder $nested) => $this->filterApplier->apply($nested, $column, $columnConfig, $filter));
        });
        $matchesBlank = $this->matchesBlankEntry($filter);

        $query->where(function (Builder $group) use ($codes, $matching, $matchesBlank, $field): void {
            $group->where(static function (Builder $any) use ($codes, $matching): void {
                foreach ($codes as $code) {
                    $any->orWhereIn(self::VALUES_COLUMN.'->'.$code, $matching);
                }
            });

            if ($matchesBlank) {
                $group->orWhere(fn (Builder $blank) => $this->whereBlank($blank, $codes, $field));
            }
        });
    }

    /**
     * ORDER BY the value subquery.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $attributeRow
     */
    public function applySort(Builder $query, array $attributeRow, string $field, string $direction): void
    {
        $query->orderBy($this->valueSubquery($attributeRow, $field), $direction);
    }

    /**
     * The value of one derived field for the row, correlated on the registry
     * the field holds: the card's tax code, or its smallest PRIMARY contact of
     * the type — min() so a card with several primaries stays deterministic
     * (mirrors RequestClientColumns::contactSortSubquery).
     *
     * @param  array<string, mixed>  $attributeRow
     */
    public function valueSubquery(array $attributeRow, string $field): QueryBuilder
    {
        $codes = $this->linkedColumns->codes($attributeRow);
        $card = DB::table(self::CARD_TABLE)
            ->where(self::CARD_TABLE.'.personable_type', (new Registry)->getMorphClass())
            ->where(static function (QueryBuilder $owner) use ($codes): void {
                foreach ($codes as $code) {
                    $owner->orWhereColumn(self::CARD_TABLE.'.personable_id', self::VALUES_COLUMN.'->'.$code);
                }
            })
            ->limit(1);

        if (isset(self::CARD_FIELDS[$field])) {
            return $card->select(self::CARD_TABLE.'.'.self::CARD_FIELDS[$field]);
        }

        return $card->join(self::CONTACTS_TABLE, self::CONTACTS_TABLE.'.contactable_id', '=', self::CARD_TABLE.'.id')
            ->where(self::CONTACTS_TABLE.'.contactable_type', (new PersonalData)->getMorphClass())
            ->where(self::CONTACTS_TABLE.'.is_primary', true)
            ->whereIn(self::CONTACTS_TABLE.'.type', RequestClientColumns::CONTACT_COLUMNS[$field])
            ->selectRaw('min('.self::CONTACTS_TABLE.'.value)');
    }

    /**
     * The distinct values of the registries the rows matching $query hold.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $attributeRow
     * @return array<int, string|null>
     */
    public function distinctValues(Builder $query, array $attributeRow, string $field, ?string $search, int $limit): array
    {
        $codes = $this->linkedColumns->codes($attributeRow);
        $needle = $search === null || $search === '' ? null : '%'.$this->filterApplier->escapeLike($search).'%';
        $cards = PersonalData::query()
            ->where('personable_type', (new Registry)->getMorphClass())
            ->where(static function (Builder $held) use ($codes, $query): void {
                foreach ($codes as $code) {
                    $held->orWhereIn('personable_id', (clone $query)->select(self::VALUES_COLUMN.'->'.$code));
                }
            });

        $values = isset(self::CARD_FIELDS[$field])
            ? $this->distinctCardValues($cards, self::CARD_FIELDS[$field], $needle, $limit)
            : $this->distinctContactValues($cards, $field, $needle, $limit);

        return $this->withBlankEntry($values, $search, fn (): bool => (clone $query)
            ->where(fn (Builder $blank) => $this->whereBlank($blank, $codes, $field))
            ->exists());
    }

    /**
     * @param  Builder<PersonalData>  $cards
     * @return array<int, string>
     */
    private function distinctCardValues(Builder $cards, string $column, ?string $needle, int $limit): array
    {
        return $cards->toBase()
            ->whereNotNull($column)
            ->where($column, '<>', '')
            ->when($needle !== null, static fn (QueryBuilder $builder) => $builder->where($column, 'like', $needle))
            ->distinct()
            ->orderBy($column)
            ->limit($limit)
            ->pluck($column)
            ->map(static fn (mixed $value): string => (string) $value)
            ->all();
    }

    /**
     * @param  Builder<PersonalData>  $cards
     * @return array<int, string>
     */
    private function distinctContactValues(Builder $cards, string $field, ?string $needle, int $limit): array
    {
        return DB::table(self::CONTACTS_TABLE)
            ->where('contactable_type', (new PersonalData)->getMorphClass())
            ->whereIn('contactable_id', $cards->select(self::CARD_TABLE.'.id'))
            ->where('is_primary', true)
            ->whereIn('type', RequestClientColumns::CONTACT_COLUMNS[$field])
            ->whereNotNull('value')
            ->when($needle !== null, static fn (QueryBuilder $builder) => $builder->where('value', 'like', $needle))
            ->distinct()
            ->orderBy('value')
            ->limit($limit)
            ->pluck('value')
            ->map(static fn (mixed $value): string => (string) $value)
            ->all();
    }

    /**
     * Rows whose field holds no registry carrying the value ("(Vuoti)"). A
     * missing key is SQL NULL, which NOT IN alone would drop.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $codes
     */
    private function whereBlank(Builder $query, array $codes, string $field): void
    {
        $filled = $this->registryIds($field, static function (Builder $valueQuery, string $column): void {
            $valueQuery->whereNotNull($column)->where($column, '<>', '');
        });

        foreach ($codes as $code) {
            $path = self::VALUES_COLUMN.'->'.$code;
            $query->where(static fn (Builder $none) => $none->whereNull($path)->orWhereNotIn($path, $filled));
        }
    }

    /**
     * The ids of the registries whose card (tax code) or primary contact of
     * the field's type passes $constrain.
     *
     * @param  callable(Builder<Model>, string): void  $constrain  receives the query and the qualified value column
     * @return Builder<PersonalData>
     */
    private function registryIds(string $field, callable $constrain): Builder
    {
        $cards = PersonalData::query()->where('personable_type', (new Registry)->getMorphClass());

        if (isset(self::CARD_FIELDS[$field])) {
            $constrain($cards, self::CARD_TABLE.'.'.self::CARD_FIELDS[$field]);

            return $cards->select('personable_id');
        }

        return $cards
            ->whereHas('contacts', static function (Builder $contacts) use ($field, $constrain): void {
                $contacts->where('is_primary', true)->whereIn('type', RequestClientColumns::CONTACT_COLUMNS[$field]);
                $constrain($contacts, self::CONTACTS_TABLE.'.value');
            })
            ->select('personable_id');
    }
}
