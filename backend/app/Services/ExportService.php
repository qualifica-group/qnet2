<?php

namespace App\Services;

use App\Authorization\LegacyIdVisibility;
use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Enums\WorkOrderType;
use App\Exports\ExportValueFormatter;
use App\Exports\ExportWriterFactory;
use App\Jobs\GenerateExportJob;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Business logic for the generic per-table export engine (spec 0014): create
 * the ExportRun + dispatch the async job (start), then stream the frozen grid
 * state into the chosen format via the shared TableQueryBuilder + the
 * pluggable ExportWriter (generate, invoked by GenerateExportJob). Mirrors
 * ImportService's disk-write conventions (private disk, uuid path).
 */
class ExportService
{
    public function __construct(
        private readonly TableRegistry $tableRegistry,
        private readonly TableQueryBuilder $queryBuilder,
        private readonly ExportWriterFactory $writerFactory,
        private readonly ExportValueFormatter $formatter,
    ) {}

    /**
     * @param  array{columns: array<int, array{colId: string, header: string}>, sortModel?: array<int, array<string, mixed>>, filterModel?: array<string, array<string, mixed>>, advancedFilters?: array<string, mixed>, customFilterRules?: array<string, mixed>|null, search?: string|null, opportunityId?: int|null, quoteId?: int|null, registryId?: int|null, referentId?: int|null, work_order_type?: string|null}  $state
     */
    public function start(User $actor, TableDefinition $definition, array $state, ExportFormat $format): ExportRun
    {
        // Step 1: build the client-facing filename from the domain + today's date.
        $filename = "{$definition->domain()}-".now()->format('Y-m-d').'.'.$format->extension();

        // Step 2: persist the run (frozen state) as `processing`. Keyed by the grid
        // DOMAIN, not resource(): a grid may share its permission resource with another
        // (project-work-orders -> work-orders) and generate() must re-resolve THAT grid.
        /** @var ExportRun $run */
        $run = DB::transaction(fn (): ExportRun => ExportRun::create([
            'resource' => $definition->domain(),
            'user_id' => $actor->id,
            'status' => ExportStatus::Processing,
            'format' => $format,
            'original_filename' => $filename,
            'state' => $state,
        ]));

        // Step 3: dispatch the async generation job.
        GenerateExportJob::dispatch($run->id);

        return $run;
    }

    /**
     * Invoked by GenerateExportJob: resolve the definition + actor, build the
     * exact filtered/sorted query the grid would show, stream it in constant
     * memory into the chosen writer, then persist the result.
     */
    public function generate(ExportRun $run): void
    {
        // Step 1: resolve the definition + the actor that started the run.
        $definition = $this->tableRegistry->resolve($run->resource);
        /** @var User $actor */
        $actor = User::query()->findOrFail($run->user_id);

        // Row-scoped definitions read the actor off the auth guard inside
        // baseQuery() (RequestManagementScope, WorkOrderVisibilityScope), and
        // those scopes are fail-closed: on a real queue connection there is no
        // authenticated user in this job, so without this the export of a
        // scoped resource would silently come out EMPTY instead of scoped.
        // The queue worker forgets the guards after every job.
        Auth::setUser($actor);

        /** @var array{columns: array<int, array{colId: string, header: string}>, sortModel?: array<int, array<string, mixed>>, filterModel?: array<string, array<string, mixed>>, advancedFilters?: array<string, mixed>, customFilterRules?: array<string, mixed>|null, search?: string|null, opportunityId?: int|null, quoteId?: int|null, registryId?: int|null, referentId?: int|null, work_order_type?: string|null, productCategoryId?: int|null, productCategoryBranchId?: int|null} $state */
        $state = $run->state;
        $columns = $state['columns'];

        // Step 2: re-apply the row scope frozen at request time (spec 0067,
        // D-5; spec 0095, D-8) — the state, not the request, is the only
        // thing that survives the async hop into this job, so the setter is
        // invoked here, never in the controller.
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

        // Step 3: build the query exactly as the grid would (allow-listed
        // filter/search/sort — shared with the interactive TableService).
        $query = $this->queryBuilder->build($definition, $state);

        // Step 4: open the writer on a private, non-guessable path. The
        // writer implementations write straight to the filesystem (never
        // through Storage::put()), so the destination directory must exist
        // up front.
        $disk = Storage::disk((string) config('exports.disk'));
        $directory = (string) config('exports.directory');
        $disk->makeDirectory($directory);

        $writer = $this->writerFactory->make($run->format);
        $path = $directory.'/'.Str::uuid().'.'.$run->format->extension();
        $writer->open($disk->path($path));

        // Step 5: header row, from the frozen state's client-resolved labels.
        $writer->writeHeaders(array_map(static fn (array $column): string => $column['header'], $columns));

        // Step 6: stream the query (constant memory), capped at max_rows —
        // breaking the loop stops the lazy cursor from fetching further pages.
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

        // Step 7: close + persist the result.
        $writer->close();

        $run->update([
            'file_path' => $path,
            'row_count' => $rowCount,
            'status' => ExportStatus::Completed,
        ]);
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
