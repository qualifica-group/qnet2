<?php

declare(strict_types=1);

namespace App\Http\Controllers\Treasury;

use App\Enums\ExportFormat;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Treasury\BalancesRequest;
use App\Http\Requests\Treasury\StatementExportRequest;
use App\Http\Requests\Treasury\StatementRequest;
use App\Http\Requests\Treasury\UnassignedRequest;
use App\Http\Resources\ExportRunResource;
use App\Models\FinancialAccount;
use App\Services\Exports\ExportRunner;
use App\Services\Treasury\AccountStatementService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * Read-only treasury endpoints (spec 0360): account statement (+ xlsx export),
 * balances and unassigned collections/payments. Authorization is in the
 * FormRequests (`treasury-movements.view` / `.export`).
 */
class AccountStatementController extends BaseApiController
{
    public function __construct(private readonly AccountStatementService $service) {}

    /** GET /api/financial-accounts/{financialAccount}/statement */
    public function statement(StatementRequest $request, FinancialAccount $financialAccount): JsonResponse
    {
        try {
            return $this->ok($this->service->statement($financialAccount, $request->filters()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['financialAccount' => $financialAccount->id]);
        }
    }

    /**
     * POST /api/financial-accounts/{financialAccount}/statement/export (spec 0465): the statement is read once here
     * (422 when the period is too long, before any run exists) and its row count decides sync or background.
     */
    public function export(StatementExportRequest $request, FinancialAccount $financialAccount, ExportRunner $runner): JsonResponse
    {
        try {
            $filters = $request->filters();
            $statement = $this->service->statement($financialAccount, $filters);

            $run = $runner->start(
                $request->user(),
                'account-statement',
                __('exports.labels.account-statement'),
                ExportFormat::Xlsx,
                "account-statement-{$financialAccount->id}.xlsx",
                ['financial_account_id' => $financialAccount->id, 'filters' => $filters->toArray(), 'rows' => count($statement['rows'])],
            );

            return $this->created(['export_run' => new ExportRunResource($run)]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['financialAccount' => $financialAccount->id]);
        }
    }

    /** GET /api/account-statements/balances */
    public function balances(BalancesRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->service->balances($request->companyId(), $request->balanceDate()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /** GET /api/account-statements/unassigned */
    public function unassigned(UnassignedRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->service->unassigned($request->companyId()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
