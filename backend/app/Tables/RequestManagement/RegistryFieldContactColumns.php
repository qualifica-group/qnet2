<?php

declare(strict_types=1);

namespace App\Tables\RequestManagement;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The Codice fiscale / Telefono / Email columns every flexible field linking
 * ONE Registry carries in the request-management grid (spec 0445): an offer
 * transferred to a new client keeps the former person in such a field, and
 * the grid shows that person's contact data beside it.
 *
 * Column id `attr.<code>.<field>`, placed right after `attr.<code>`, read-only.
 * Values follow the client columns' rules (RequestClientColumns): the card's
 * tax code and its PRIMARY phone/email, selected by the page query itself
 * (selectValues) so a page costs no query per row. Filter, sort and distinct
 * values are RegistryFieldContactQuery's.
 */
final class RegistryFieldContactColumns
{
    /** The derived fields, in display order. */
    public const array FIELDS = ['tax_code', 'phone', 'email'];

    private const string REGISTRY_ENTITY = 'registries';

    private const string FIELD_SEPARATOR = '.';

    private const string LABEL_SEPARATOR = ' · ';

    private const string LABEL_KEY_PREFIX = 'attributes.registry_contact_columns.';

    /** Prefix of the page query's select aliases (selectValues). */
    private const string ALIAS_PREFIX = 'registry_contact__';

    public function __construct(
        private readonly AttributeColumnBuilder $columnBuilder,
        private readonly RegistryFieldContactQuery $contactQuery,
    ) {}

    /**
     * A single-registry relation field (spec 0445, D-1).
     *
     * @param  array<string, mixed>  $attributeRow
     */
    public function appliesTo(array $attributeRow): bool
    {
        $target = $attributeRow['relation_target'] ?? [];

        return $attributeRow['type'] === 'relation'
            && ($target['entity_type'] ?? null) === self::REGISTRY_ENTITY
            && ($target['cardinality'] ?? 'one') === 'one';
    }

    /**
     * The attribute columns with each registry field's three columns inserted
     * right after it, `order` renumbered from the first one (D-2).
     *
     * @param  array<int, array<string, mixed>>  $resolved
     * @param  Collection<int, array<string, mixed>>  $attributes
     * @return array<int, array<string, mixed>>
     */
    public function withResolvedColumns(array $resolved, Collection $attributes): array
    {
        $order = $resolved[0]['order'] ?? 0;

        return $this->interleave($resolved, $attributes, function (array $column, ?array $attributeRow) use (&$order): array {
            $columns = [[...$column, 'order' => $order++]];

            foreach ($attributeRow === null ? [] : self::FIELDS as $field) {
                $columns[] = [...$this->rawColumn($attributeRow, $field), 'visible' => true, 'width' => null, 'order' => $order++, 'hasFilterValues' => true, 'options' => null];
            }

            return $columns;
        });
    }

    /**
     * The raw declarations (columns(), allow-lists, default layout) with each
     * registry field's three columns right after it.
     *
     * @param  array<int, array<string, mixed>>  $raw
     * @param  Collection<int, array<string, mixed>>  $attributes
     * @return array<int, array<string, mixed>>
     */
    public function withRawColumns(array $raw, Collection $attributes): array
    {
        return $this->interleave($raw, $attributes, fn (array $column, ?array $attributeRow): array => [
            $column,
            ...array_map(fn (string $field): array => $this->rawColumn($attributeRow ?? [], $field), $attributeRow === null ? [] : self::FIELDS),
        ]);
    }

    /**
     * The registry field and the derived field a column id addresses, or null.
     *
     * @param  Collection<int, array<string, mixed>>  $attributes
     * @return array{0: array<string, mixed>, 1: string}|null
     */
    public function resolve(string $columnId, Collection $attributes): ?array
    {
        $code = $this->columnBuilder->codeFor($columnId);
        $separator = $code === null ? false : strrpos($code, self::FIELD_SEPARATOR);

        if ($separator === false) {
            return null;
        }

        $field = substr((string) $code, $separator + 1);
        $attributeRow = $attributes->firstWhere('code', substr((string) $code, 0, $separator));

        return $attributeRow !== null && $this->appliesTo($attributeRow) && in_array($field, self::FIELDS, true)
            ? [$attributeRow, $field]
            : null;
    }

    /**
     * Add each derived value to the page query as a correlated subselect.
     *
     * @param  Builder<Model>  $query
     * @param  Collection<int, array<string, mixed>>  $attributes
     */
    public function selectValues(Builder $query, Collection $attributes): void
    {
        $registryFields = $attributes->filter(fn (array $attributeRow): bool => $this->appliesTo($attributeRow));

        if ($registryFields->isEmpty()) {
            return;
        }

        // A query without explicit columns would otherwise select ONLY these.
        if ($query->getQuery()->columns === null) {
            $query->select($query->qualifyColumn('*'));
        }

        foreach ($registryFields as $attributeRow) {
            foreach (self::FIELDS as $field) {
                $query->addSelect([$this->alias($attributeRow, $field) => $this->contactQuery->valueSubquery($attributeRow, $field)]);
            }
        }
    }

    /**
     * The derived values of one row, keyed by column id (D-3): null when the
     * row was not read through selectValues().
     *
     * @param  Collection<int, array<string, mixed>>  $attributes
     * @return array<string, string|null>
     */
    public function rowValues(Model $row, Collection $attributes): array
    {
        $values = [];

        foreach ($attributes->filter(fn (array $attributeRow): bool => $this->appliesTo($attributeRow)) as $attributeRow) {
            foreach (self::FIELDS as $field) {
                $value = $row->getAttributes()[$this->alias($attributeRow, $field)] ?? null;
                $values[$this->id($attributeRow, $field)] = $value === null ? null : (string) $value;
            }
        }

        return $values;
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     * @param  Collection<int, array<string, mixed>>  $attributes
     * @param  callable(array<string, mixed>, array<string, mixed>|null): array<int, array<string, mixed>>  $expand  receives the registry field's row, or null
     * @return array<int, array<string, mixed>>
     */
    private function interleave(array $columns, Collection $attributes, callable $expand): array
    {
        $rows = $attributes->keyBy(fn (array $attributeRow): string => $this->columnBuilder->id($attributeRow));
        $result = [];

        foreach ($columns as $column) {
            $attributeRow = $rows->get($column['id']);
            $result = [...$result, ...$expand($column, $attributeRow !== null && $this->appliesTo($attributeRow) ? $attributeRow : null)];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $attributeRow
     * @return array<string, mixed>
     */
    private function rawColumn(array $attributeRow, string $field): array
    {
        return [
            'id' => $this->id($attributeRow, $field),
            'label' => $attributeRow['name'].self::LABEL_SEPARATOR.__(self::LABEL_KEY_PREFIX.$field),
            'type' => 'text',
            'visible' => false,
            'sortable' => true,
            'filterable' => true,
            'filterType' => 'text',
            'editable' => false,
            'nullable' => true,
            'source' => 'attribute',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributeRow
     */
    private function id(array $attributeRow, string $field): string
    {
        return $this->columnBuilder->id($attributeRow).self::FIELD_SEPARATOR.$field;
    }

    /**
     * @param  array<string, mixed>  $attributeRow
     */
    private function alias(array $attributeRow, string $field): string
    {
        return self::ALIAS_PREFIX.$attributeRow['code'].'__'.$field;
    }
}
