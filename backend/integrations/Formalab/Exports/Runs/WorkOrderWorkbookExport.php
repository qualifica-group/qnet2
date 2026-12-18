<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\Runs;

use App\Exports\Runs\ExportKind;
use App\Models\ExportRun;
use App\Models\User;

/**
 * A Formalab workbook over commesse chosen at request time (spec 0465, D-2): its size is the number of
 * commesse, compared with `exports.sync_max_work_orders`; the ids travel in the run's frozen state.
 */
abstract class WorkOrderWorkbookExport implements ExportKind
{
    public function estimate(ExportRun $run, User $actor): ?int
    {
        return count($this->workOrderIds($run));
    }

    public function syncLimit(): int
    {
        return (int) config('exports.sync_max_work_orders');
    }

    /**
     * @return list<int>
     */
    protected function workOrderIds(ExportRun $run): array
    {
        /** @var array{work_order_ids: list<int>} $state */
        $state = $run->state;

        return $state['work_order_ids'];
    }
}
