<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tree;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Tree\TreeRecordsRequest;
use App\Models\User;
use App\Services\Tree\TreeRecords;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/{work-orders|opportunities|quotes}/tree/records (specs 0445 D-15,
 * 0447): the records of one node of the "Albero", for its popup.
 */
class TreeRecordsController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(private readonly TreeRecords $records) {}

    public function __invoke(TreeRecordsRequest $request): JsonResponse
    {
        try {
            $source = $request->source();
            $this->authorize('viewAny', $source->modelClass());

            /** @var User $actor */
            $actor = $request->user();

            return $this->ok($this->records->handle($source, $request->steps(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
