<?php

namespace App\Services;

use App\Authorization\LegacyIdVisibility;
use App\Enums\WorkOrderType;
use App\Exports\ExportValueFormatter;
use App\Exports\ExportWriterFactory;
use App\Exports\Runs\ExportKind;
use App\Models\ExportRun;
use App\Models\User;
use App\Services\Table\TableQueryBuilder;
use App\Tables\CategoryTabs\FilterScopedAttributeColumns;
use App\Tables\ProductCategoryScopable;
use App\Tables\Quotes\OpportunityScopedTableDefinition;
use App\Tables\ReferentScopable;
use App\Tables\RegistryScopable;
use App\Tables\TableDefinition;
use App\Tables\TableRegistry;
use App\Tables\WorkOrders\QuoteScopedTableDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The export kind of every table of config/tables.php (spec 0014, 0465 D-1):
 * the frozen grid state streamed into the chosen format via the shared
 * TableQueryBuilder + the pluggable ExportWriter. Started by ExportRunner,
 * written by ExportRunGenerator (inside the request or on the exports queue).
 */
class ExportService implements ExportKind
{
    public function __construct(
        private readonly TableRegistry $tableRegistry,
        private readonly TableQueryBuilder $queryBuilder,
        private readonly ExportWriterFactory $writerFactory,
        private readonly ExportValueFormatter $formatter,
    ) {}

    /**
     * The rows the grid query returns, up to the export cap (the file stops there).
     */
    public function estimate(ExportRun $run, User $actor): ?int
    {
        return min($this->scopedQuery($run)['query']->count(), (int) config('exports.max_rows'));
    }

    public function syncLimit(): int
    {
        return (int) config('exports.sync_max_rows');
    }

    /**
     * Streams the exact filtered/sorted query the grid shows, in constant memory, into the run's format.
     */
    public function write(ExportRun $run, User $actor, string $path): int
    {
        // Step 1: the grid query, as the actor (the generator set the auth guard)
        ['definition' => $definition, 'query' => $query] = $this->scopedQuery($run);
        /** @var array{columns: array<int, array{colId: string, header: string}>} $state */
        $state = $run->state;
        $columns = $state['columns'];

        // Step 2: header row, from the frozen state's client-resolved labels
        $writer = $this->writerFactory->make($run->format);
        $writer->open($path);
        $writer->writeHeaders(array_map(static fn (array $column): string => $column['header'], $columns));

        // Step 3: stream the query capped at max_rows: breaking the loop stops the lazy cursor
        $columnTypes = $this->columnTypesById($definition);
        $maxRows = (int) config('exports.max_rows');
        $rowCount = 0;

        foreach ($query->lazy((int) config('exports.chunk_size')) as $model) {
            if ($rowCount >= $maxRows) {
                break;
            }

            /** @var Model $model */
            $mapped = LegacyIdVisibility::attachToRow($definition->mapRow($actor, $model), $model, $actor);
            $writer->writeRow($this->formatRow($mapped, $columns, $columnTypes));
            $rowCount++;
        }

        $writer->close();

        return $rowCount;
    }

    /**
     * The definition of the run's grid with the row scope frozen at request time re-applied (spec 0067 D-5, 0095
     * D-8, 0199, 0336, 0359, 0439): the state, not the request, is what survives the hop into a queued job.
     *
     * @return array{definition: TableDefinition, query: Builder<Model>}
     */
    private function scopedQuery(ExportRun $run): array
    {
        $definition = $this->tableRegistry->resolve($run->resource);
        /** @var array{columns: array<int, array{colId: string, header: string}>, sortModel?: array<int, array<string, mixed>>, filterModel?: array<string, array<string, mixed>>, advancedFilters?: array<string, mixed>, customFilterRules?: array<string, mixed>|null, search?: string|null, opportunityId?: int|null, quoteId?: int|null, registryId?: int|null, referentId?: int|null, work_order_type?: string|null, productCategoryId?: int|null, productCategoryBranchId?: int|null} $state */
        $state = $run->state;

        if ($definition instanceof OpportunityScopedTableDefinition && ($state['opportunityId'] ?? null) !== null) {
            $definition->scopeToOpportunity($state['opportunityId']);
        }

        if ($definition instanceof QuoteScopedTableDefinition && ($state['quoteId'] ?? null) !== null) {
            $definition->scopeToQuote($state['quoteId']);
        }

        if ($definition instanceof QuoteScopedTableDefinition && ($state['work_order_type'] ?? null) !== null) {
            $definition->scopeToWorkOrderType(WorkOrderType::tryFrom($state['work_order_type']));
        }

        if ($definition instanceof RegistryScopable && ($state['registryId'] ?? null) !== null) {
            $definition->scopeToRegistry($state['registryId']);
        }

        if ($definition instanceof ReferentScopable && ($state['referentId'] ?? null) !== null) {
            $definition->scopeToReferent($state['referentId']);
        }

        // The category tab (or, spec 0439, the parent category of the menu page) the export started from.
        if ($definition instanceof ProductCategoryScopable) {
            $definition->scopeToProductCategory($state['productCategoryId'] ?? null);
            $definition->scopeToProductCategoryBranch($state['productCategoryBranchId'] ?? null);
        }

        // The flexible columns follow the saved filters' category (spec 0374, D-3).
        if ($definition instanceof FilterScopedAttributeColumns) {
            $definition->scopeAttributeColumnsForRows($state['advancedFilters'] ?? []);
        }

        // Allow-listed filter/search/sort, shared with the interactive TableService.
        return ['definition' => $definition, 'query' => $this->queryBuilder->build($definition, $state)];
    }

    /**
     * @param  array<string, mixed>  $mapped
     * @param  array<int, array{colId: string, header: string}>  $columns
     * @param  array<string, string>  $columnTypes
     * @return array<int, string>
     */
    private function formatRow(array $mapped, array $columns, array $columnTypes): array
    {
        return array_map(
            fn (array $column): string => $this->formatter->format(
                $mapped[$column['colId']] ?? null,
                $columnTypes[$column['colId']] ?? 'text',
            ),
            $columns,
        );
    }

    /**
     * @return array<string, string>
     */
    private function columnTypesById(TableDefinition $definition): array
    {
        $types = [];

        foreach ($definition->columns() as $column) {
            $types[$column['id']] = $column['type'];
        }

        return $types;
    }
}
