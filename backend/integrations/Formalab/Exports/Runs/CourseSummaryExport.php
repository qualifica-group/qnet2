<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

use App\Models\ExportRun;
use App\Models\User;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryReader;
use Integrations\Formalab\Exports\CourseSummary\CourseSummaryWriter;

/**
 * The training courses summary workbook (spec 0456).
 * Registered as `formalab-course-summary` by FormalabServiceProvider.
 */
final class CourseSummaryExport extends WorkOrderWorkbookExport
{
    public function __construct(
        private readonly CourseSummaryReader $reader,
        private readonly CourseSummaryWriter $summary,
    ) {}

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $workOrderIds = $this->workOrderIds($run);
        $costs = $this->reader->costs($workOrderIds);
        $this->summary->write($path, $costs['products'], $costs['costs'], $this->reader->rows($workOrderIds));

        return count($workOrderIds);
    }
}
