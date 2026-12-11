<?php

namespace App\Policies;

use App\Policies\Abstracts\BasePolicy;
use App\Services\WorkOrders\WorkOrderTypeAccess;

/**
 * The permissions of the "Commesse di Progetto" module: `viewAny` lists the
 * project commesse, `view` opens one (user decision 2026-11-25), `create`
 * creates one and `viewAll` sees them all, not only the actor's own (user
 * decision 2026-12-09). Bound to no model: the record is a WorkOrder, whose
 * WorkOrderPolicy and WorkOrderVisibilityScope ask for these on a project
 * commessa (WorkOrderTypeAccess). Declared here so `permissions:sync`
 * creates them.
 */
class ProjectWorkOrderPolicy extends BasePolicy
{
    protected function resource(): string
    {
        return WorkOrderTypeAccess::PROJECT_RESOURCE;
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return ['viewAny', 'view', 'create', 'viewAll'];
    }
}
