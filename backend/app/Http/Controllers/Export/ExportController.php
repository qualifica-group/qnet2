<?php

namespace App\Http\Controllers\Export;

use App\Enums\ExportFormat;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Export\CreateExportRequest;
use App\Http\Resources\ExportRunResource;
use App\Models\User;
use App\RequestManagement\RequestModule;
use App\Services\Exports\ExportRunner;
use App\Tables\TableDefinition;
use App\Tables\TableRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Start of the generic table export (spec 0014, 0465). One controller serves
 * every domain with a registered TableDefinition; {domain} resolves it
 * through the TableRegistry (unknown → 404). Status, download and the list of
 * the runs are the unified ExportRunController's. Authorization (deny → 403)
 * via `authorizeExport()`: for a domain that maps onto a
 * `RequestModule` case (`request-management`/`enrollee-management`, spec 0130
 * D-7) that means the module's OWN `{domain}.export` ability, never
 * `quotes.export` — every other domain keeps the pre-existing behaviour,
 * `Gate::allows('export', $definition->modelClass())`.
 *
 * @see ExportRunner
 */
class ExportController extends BaseApiController
{
    /** Domain whose export is gated by the same permission that opens its table (spec 0365). */
    private const string VIEW_GATED_DOMAIN = 'agent-sales-report';

    public function __construct(
        private readonly TableRegistry $registry,
        private readonly ExportRunner $runner,
    ) {}

    /**
     * POST /api/exports/{domain}: start the export of the grid (spec 0465: inside the request when small, on the
     * exports queue otherwise).
     */
    public function store(CreateExportRequest $request, string $domain): JsonResponse
    {
        try {
            // Step 1: the grid and the export permission
            $definition = $this->registry->resolve($domain); // 404 if unknown
            /** @var User $actor */
            $actor = $request->user();
            $this->authorizeExport($definition, $actor, $domain);

            // Step 2: the grid state frozen for the run (the row scopes must survive the hop into the job)
            $format = ExportFormat::from($request->validated('format'));
            $state = $request->safe()->only(['columns', 'sortModel', 'filterModel', 'advancedFilters', 'customFilterRules', 'search', 'opportunityId', 'quoteId', 'registryId', 'referentId', 'work_order_type', 'productCategoryId', 'productCategoryBranchId']);
            $basename = "{$definition->domain()}-".now()->format('Y-m-d');
            $label = trim((string) $request->validated('label')) ?: $basename;

            // Step 3: the run, keyed by the grid DOMAIN (a grid may share its permission resource with another)
            $run = $this->runner->start($actor, $definition->domain(), $label, $format, $basename.'.'.$format->extension(), $state);

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * Single enforcement point: deny → AuthorizationException → 403.
     *
     * Spec 0130, D-7: for `request-management`/`enrollee-management` the
     * ability is `{domain}.export` — reading it off `RequestModule` rather
     * than the definition's `modelClass()` closes the pre-existing
     * incongruity where BOTH resolved `quotes.export` (Quote is what the row
     * IS, not what governs the module, mirrors `authorizeViewAny()`'s own
     * deviation in RequestManagementTableDefinition). Every other domain is
     * untouched. Spec 0365: `agent-sales-report` is gated by its own view
     * permission (`agent-sales-report.view`), not by `quotes.export`.
     *
     * @throws AuthorizationException
     */
    private function authorizeExport(TableDefinition $definition, User $actor, string $domain): void
    {
        $module = RequestModule::tryFrom($domain);

        $allowed = match (true) {
            $module !== null => $actor->can($module->permission('export')),
            // Spec 0365: the report has no `export` ability of its own; opening it is the grant.
            $domain === self::VIEW_GATED_DOMAIN => $definition->authorizeViewAny($actor),
            default => Gate::forUser($actor)->allows('export', $definition->modelClass()),
        };

        Gate::allowIf($allowed);
    }
}
