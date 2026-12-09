<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tree;

use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Tree\TreeRequest;
use App\Models\User;
use App\Services\Tree\TreeBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * GET /api/{work-orders|project-work-orders|opportunities|quotes}/tree (specs 0445, 0447): the
 * module's "Albero", its visible records grouped on the requested levels with
 * each node's totals. Gated by the module's list permission (TreeSource::canViewAny).
 */
class TreeController extends BaseApiController
{
    public function __construct(private readonly TreeBuilder $builder) {}

    public function __invoke(TreeRequest $request): JsonResponse
    {
        try {
            $source = $request->source();

            /** @var User $actor */
            $actor = $request->user();
            Gate::allowIf($source->canViewAny($actor));

            return $this->ok($this->builder->handle($source, $request->levels(), $request->parentCategoryId(), $actor));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }
}
