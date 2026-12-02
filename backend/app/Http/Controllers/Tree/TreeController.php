<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tree;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Tree\TreeRequest;
use App\Models\User;
use App\Services\Tree\TreeBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * GET /api/{work-orders|opportunities|quotes}/tree (specs 0445, 0447): the
 * module's "Albero", its visible records grouped on the requested levels with
 * each node's totals. Gated by the module's `viewAny`.
 */
class TreeController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(private readonly TreeBuilder $builder) {}

    public function __invoke(TreeRequest $request): JsonResponse
    {
        try {
            $source = $request->source();
            $this->authorize('viewAny', $source->modelClass());

            /** @var User $actor */
            $actor = $request->user();

            return $this->ok($this->builder->handle($source, $request->levels(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
