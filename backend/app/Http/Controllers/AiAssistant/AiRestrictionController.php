<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiAssistant;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\AiAssistant\SaveRoleRestrictionsRequest;
use App\Http\Requests\AiAssistant\SaveUserRestrictionsRequest;
use App\Http\Resources\AiAssistant\AiRoleRestrictionResource;
use App\Http\Resources\AiAssistant\AiUserRestrictionResource;
use App\Services\AiAssistant\Restrictions\AiRestrictionService;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * The restrictions of the AI, per role and per person (spec 0457). Authorization is the `super-admin` route
 * middleware, as for the other settings of the assistant.
 */
class AiRestrictionController extends BaseApiController
{
    public function __construct(private readonly AiRestrictionService $restrictions) {}

    /**
     * GET /api/ai-assistant/restrictions/roles
     */
    public function roles(): JsonResponse
    {
        try {
            return $this->ok($this->roleList());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/restrictions/roles
     */
    public function updateRoles(SaveRoleRestrictionsRequest $request): JsonResponse
    {
        try {
            $this->restrictions->saveRoles($request->validated('items'), $request->user());

            return $this->ok($this->roleList());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/ai-assistant/restrictions/users
     */
    public function users(): JsonResponse
    {
        try {
            return $this->ok($this->userList());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/ai-assistant/restrictions/users
     */
    public function updateUsers(SaveUserRestrictionsRequest $request): JsonResponse
    {
        try {
            $this->restrictions->saveUsers($request->validated('items'), $request->user());

            return $this->ok($this->userList());
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * @return array{items: array<int, mixed>}
     */
    private function userList(): array
    {
        return ['items' => AiUserRestrictionResource::collection($this->restrictions->userItems())->resolve()];
    }

    /**
     * @return array{items: array<int, mixed>}
     */
    private function roleList(): array
    {
        return ['items' => AiRoleRestrictionResource::collection($this->restrictions->roleItems())->resolve()];
    }
}
