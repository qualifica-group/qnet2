<?php

namespace Database\Seeders;

use App\Enums\WorkOrderType;
use App\Services\RoleAssignmentGuard;
use App\Services\WorkOrders\WorkOrderTypeAccess;
use Database\Seeders\QualificaCatalog\DepartmentRoleCatalogue;
use Database\Seeders\QualificaCatalog\OperatorRoleCatalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * One-shot aligning "Commesse di Progetto" to its own create and see-all
 * permissions (user decision 2026-12-09):
 * `php artisan db:seed --class=ProjectWorkOrderPermissionsAlignmentSeeder --force`.
 *
 * - `project-work-orders.create`: admin, reparto HR (base and senior),
 *   super-admin and, for now, every role that creates or edits Commesse
 *   (`work-orders.create|update`, user decision 2026-12-17: the two modules
 *   will be told apart later from the Role form). Taken from every other role
 *   and direct grant.
 * - `project-work-orders.viewAll`: nobody, so everyone sees only the project
 *   commesse they are Responsabile or Partecipante of (super-admin still sees
 *   all through the Gate bypass).
 *
 * A role missing on this installation is skipped. Re-running it restores this
 * alignment: grants given later from the Role form are taken back.
 */
class ProjectWorkOrderPermissionsAlignmentSeeder extends Seeder
{
    private const string GUARD = 'web';

    /** The roles that create project commesse. */
    public const array CREATOR_ROLES = [
        OperatorRoleCatalogue::ADMIN_ROLE,
        DepartmentRoleCatalogue::HUMAN_RESOURCES,
        DepartmentRoleCatalogue::HUMAN_RESOURCES.DepartmentRoleCatalogue::SENIOR_SUFFIX,
        RoleAssignmentGuard::PRIVILEGED_ROLE,
    ];

    /** The Commesse permissions whose roles create project commesse too (user decision 2026-12-17). */
    public const array WORK_ORDER_WRITE_PERMISSIONS = ['work-orders.create', 'work-orders.update'];

    public function run(): void
    {
        $create = Permission::findOrCreate(WorkOrderTypeAccess::createPermission(WorkOrderType::Project), self::GUARD);
        $viewAll = Permission::findOrCreate(WorkOrderTypeAccess::viewAllPermission(WorkOrderType::Project), self::GUARD);

        DB::transaction(function () use ($create, $viewAll): void {
            // Step 1: create, only to the creator roles and to whoever writes Commesse.
            $create->users()->detach();
            $create->roles()->sync($this->creatorRoleIds());

            // Step 2: viewAll, to nobody.
            $viewAll->users()->detach();
            $viewAll->roles()->detach();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Commesse di Progetto: creazione a '.$create->roles()->pluck('name')->implode(', ').'; "Visualizza tutti" a nessuno.');
    }

    /** @return array<int, int> */
    private function creatorRoleIds(): array
    {
        return Role::query()
            ->where('guard_name', self::GUARD)
            ->where(fn ($query) => $query
                ->whereIn('name', self::CREATOR_ROLES)
                ->orWhereHas('permissions', fn ($permissions) => $permissions->whereIn('name', self::WORK_ORDER_WRITE_PERMISSIONS)))
            ->pluck('id')
            ->all();
    }
}
