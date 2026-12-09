<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tree;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Tree\TreeRecordsRequest;
use App\Models\User;
use App\Services\Tree\TreeRecords;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * GET /api/{work-orders|project-work-orders|opportunities|quotes}/tree/records (specs 0445 D-15,
 * 0447): the records of one node of the "Albero", for its popup.
 */
class TreeRecordsController extends BaseApiController
{
    public function __construct(private readonly TreeRecords $records) {}

    public function __invoke(TreeRecordsRequest $request): JsonResponse
    {
        try {
            $source = $request->source();

            /** @var User $actor */
            $actor = $request->user();
            Gate::allowIf($source->canViewAny($actor));

            return $this->ok($this->records->handle($source, $request->steps(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
