<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

use App\Models\ExportRun;
use App\Models\User;
use Integrations\Formalab\Exports\LearnerStatementsBulkExporter;
use Integrations\Formalab\Services\LearnerStatement\StatementSelection;

/**
 * The learners' statements workbook (spec 0460): Riepilogo plus one sheet per commessa.
 * Registered as `formalab-learner-statements` by FormalabServiceProvider.
 */
final class LearnerStatementsExport extends WorkOrderWorkbookExport
{
    public function __construct(
        private readonly StatementSelection $selection,
        private readonly LearnerStatementsBulkExporter $statements,
    ) {}

    public function write(ExportRun $run, User $actor, string $path): int
    {
        // The costs visibility is checked again: it may have changed since the request.
        $workOrders = $this->selection->visible($this->workOrderIds($run), $actor);
        $this->statements->write($workOrders, $path);

        return $workOrders->count();
    }
}
