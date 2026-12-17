<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

use App\Models\User;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryReader;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryWriter;
use Integrations\Formalab\Exports\LearnerStatementsBulkExporter;
use Integrations\Formalab\Services\LearnerStatement\StatementSelection;

/**
 * Writes a Formalab workbook of frozen commesse, as the synchronous downloads did:
 * the learners' statements (spec 0460) or the course summary (spec 0456).
 */
final class FormalabExportWriter
{
    public function __construct(
        private readonly StatementSelection $selection,
        private readonly LearnerStatementsBulkExporter $statements,
        private readonly CourseSummaryReader $reader,
        private readonly CourseSummaryWriter $summary,
    ) {}

    /**
     * @param  list<int>  $workOrderIds
     * @return int the commesse written
     */
    public function write(FormalabExport $export, array $workOrderIds, User $actor, string $path): int
    {
        return match ($export) {
            FormalabExport::LearnerStatements => $this->writeLearnerStatements($workOrderIds, $actor, $path),
            FormalabExport::CourseSummary => $this->writeCourseSummary($workOrderIds, $path),
        };
    }

    /**
     * @param  list<int>  $workOrderIds
     */
    private function writeLearnerStatements(array $workOrderIds, User $actor, string $path): int
    {
        // The costs visibility is checked again: it may have changed since the request.
        $workOrders = $this->selection->visible($workOrderIds, $actor);
        $this->statements->write($workOrders, $path);

        return $workOrders->count();
    }

    /**
     * @param  list<int>  $workOrderIds
     */
    private function writeCourseSummary(array $workOrderIds, string $path): int
    {
        $costs = $this->reader->costs($workOrderIds);
        $this->summary->write($path, $costs['products'], $costs['costs'], $this->reader->rows($workOrderIds));

        return count($workOrderIds);
    }
}
