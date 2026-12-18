<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\DataObjects\Treasury\StatementFilters;
use App\Exports\Treasury\AccountStatementExporter;
use App\Models\ExportRun;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\Treasury\AccountStatementService;

/**
 * The account statement as xlsx (spec 0360, 0465): state = `financial_account_id`, the resolved `filters` and the
 * statement's `rows`, counted by the start endpoint that already validated the period.
 */
final class AccountStatementExport extends RowLimitedExport
{
    public function __construct(
        private readonly AccountStatementService $statements,
        private readonly AccountStatementExporter $exporter,
    ) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return (int) $run->state['rows'];
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $account = FinancialAccount::query()->findOrFail($run->state['financial_account_id']);
        $statement = $this->statements->statement($account, StatementFilters::fromArray($run->state['filters']));

        $this->exporter->write($statement, $path);

        return count($statement['rows']);
    }
}
