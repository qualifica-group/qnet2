<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\SaveCompanySpendLimitRequest;
use App\Http\Requests\AiAssistant\SaveFunctionSpendLimitsRequest;
use App\Http\Requests\AiAssistant\SaveUserSpendLimitsRequest;
use App\Models\BusinessFunction;
use App\Models\User;
use App\Services\AiAssistant\SpendLimits\AiFunctionSpendLimitService;
use App\Services\AiAssistant\SpendLimits\AiSpendLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * The spend limits of the AI (spec 0458), one group of actions for each subject. Authorization is the
 * `super-admin` route middleware, as for the other settings of the assistant.
 */
class AiSpendLimitController extends BaseApiController
{
    public function __construct(private readonly AiSpendLimitService $limits, private readonly AiFunctionSpendLimitService $functionLimits) {}

    /**
     * GET /api/ai-assistant/spend-limits/company
     */
    public function company(): JsonResponse
    {
        try {
            return $this->ok($this->limits->company());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/spend-limits/company
     */
    public function updateCompany(SaveCompanySpendLimitRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->limits->saveCompany($request->validated(), $request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/ai-assistant/spend-limits/company/reset
     */
    public function resetCompany(Request $request): JsonResponse
    {
        try {
            return $this->ok($this->limits->resetCompany($request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/ai-assistant/spend-limits/functions
     */
    public function functions(): JsonResponse
    {
        try {
            return $this->ok($this->functionLimits->functions());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/ai-assistant/spend-limits/users
     */
    public function users(): JsonResponse
    {
        try {
            return $this->ok($this->limits->users());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/spend-limits/functions
     */
    public function updateFunctions(SaveFunctionSpendLimitsRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->functionLimits->save($request->validated(), $request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/spend-limits/users
     */
    public function updateUsers(SaveUserSpendLimitsRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->limits->saveUsers($request->validated(), $request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/ai-assistant/spend-limits/functions/{businessFunction}/reset
     */
    public function resetFunction(Request $request, BusinessFunction $businessFunction): JsonResponse
    {
        try {
            return $this->ok($this->functionLimits->reset($businessFunction, $request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/ai-assistant/spend-limits/users/{user}/reset
     */
    public function resetUser(Request $request, User $user): JsonResponse
    {
        try {
            return $this->ok($this->limits->resetUser($user, $request->user()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
