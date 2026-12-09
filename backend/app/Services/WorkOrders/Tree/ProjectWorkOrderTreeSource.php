<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderType;
use App\Models\User;
use App\Services\WorkOrders\WorkOrderTypeAccess;

/**
 * The "Albero" of Commesse di Progetto (user request 2026-12-09): the Commesse
 * tree (levels, values, popup rows) on the project commesse, gated by the
 * module's own `project-work-orders.viewAny`, as its grid.
 */
final class ProjectWorkOrderTreeSource extends WorkOrderTreeSource
{
    public function canViewAny(User $actor): bool
    {
        return $actor->can(WorkOrderTypeAccess::viewAnyPermission(WorkOrderType::Project));
    }

    protected function type(): WorkOrderType
    {
        return WorkOrderType::Project;
    }
}
