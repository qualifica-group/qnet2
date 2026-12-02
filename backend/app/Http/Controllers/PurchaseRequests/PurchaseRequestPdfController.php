<?php

declare(strict_types=1);

namespace App\Http\Controllers\PurchaseRequests;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\PurchaseRequests\PurchaseRequestPdfRenderer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * GET /api/purchase-requests/{purchaseRequest}/pdf (spec 0441): the request
 * as a `.pdf` with the fixed printout, a pure READ gated by the `view` policy,
 * generated in-request and streamed back.
 */
class PurchaseRequestPdfController extends BaseApiController
{
    use AuthorizesRequests;

    private const string CONTENT_TYPE = 'application/pdf';

    public function __construct(private readonly PurchaseRequestPdfRenderer $renderer) {}

    public function __invoke(Request $request, PurchaseRequest $purchaseRequest): StreamedResponse|JsonResponse
    {
        try {
            $this->authorize('view', $purchaseRequest);

            /** @var User $actor */
            $actor = $request->user();
            $pdf = $this->renderer->render($purchaseRequest, $actor);

            return response()->streamDownload(
                static function () use ($pdf): void {
                    echo $pdf['bytes'];
                },
                $pdf['filename'],
                ['Content-Type' => self::CONTENT_TYPE],
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['purchaseRequest' => $purchaseRequest->id]);
        }
    }
}
