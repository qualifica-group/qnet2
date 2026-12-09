<?php

declare(strict_types=1);

namespace App\Http\Controllers\DocumentiOk;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\DocumentiOk\SaveDocumentiOkSettingsRequest;
use App\Http\Resources\DocumentiOkSettingResource;
use App\Models\DocumentChecklist;
use App\Services\DocumentiOk\DocumentiOkSettingsService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * DocumentiOk connection (base URL + token) of the document checklists
 * (spec 0403, D-2). Every action requires `document-checklists.manageConnection`.
 */
class DocumentiOkSettingsController extends BaseApiController
{
    use AuthorizesRequests;

    private const UNPROCESSABLE = 422;

    public function __construct(private readonly DocumentiOkSettingsService $service) {}

    /**
     * GET /api/documenti-ok/settings
     */
    public function show(): JsonResponse
    {
        try {
            $this->authorize('manageConnection', DocumentChecklist::class);

            return $this->ok(new DocumentiOkSettingResource($this->service->current()));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT /api/documenti-ok/settings
     */
    public function update(SaveDocumentiOkSettingsRequest $request): JsonResponse
    {
        try {
            $this->authorize('manageConnection', DocumentChecklist::class);

            return $this->ok(new DocumentiOkSettingResource(
                $this->service->save($request->baseUrl(), $request->newToken(), $request->changesWebhookSecret(), $request->newWebhookSecret()),
            ));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/documenti-ok/settings/test
     */
    public function test(): JsonResponse
    {
        try {
            $this->authorize('manageConnection', DocumentChecklist::class);

            $result = $this->service->test();

            if ($result === null) {
                return $this->fail(__('documenti_ok.connection_not_configured'), self::UNPROCESSABLE);
            }

            return $this->ok($result);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
