<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ReportFilterView;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization for a saved statistics filter (spec 0454 D-4): only the owner
 * edits or deletes it; sharing needs the SAME permission as the tables' saved
 * filters (`table-filter-views.publish`), so no new permission exists.
 *
 * Deliberately NOT extending BasePolicy: SyncPermissions would otherwise
 * create a `report-filter-views.*` catalogue nobody checks. Super-admin passes
 * through Gate::before (AppServiceProvider).
 */
class ReportFilterViewPolicy
{
    public const string PUBLISH_PERMISSION = 'table-filter-views.publish';

    public function publish(User $user): bool
    {
        return $user->can(self::PUBLISH_PERMISSION);
    }

    public function delete(User $user, ReportFilterView $view): Response
    {
        return $view->user_id === $user->id
            ? Response::allow()
            : Response::deny(__('authorization.table_filter_view_not_owner'));
    }
}
