<?php

namespace Database\Seeders;

use App\Services\RoleAssignmentGuard;
use Database\Seeders\QualificaCatalog\DepartmentRoleCatalogue;
use Database\Seeders\QualificaCatalog\HrOfficeRoleCatalogue;
use Database\Seeders\QualificaCatalog\OperatorRoleCatalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * One-shot closing the Assenze page to every operator but HR (user decision
 * 2026-12-16): `php artisan db:seed --class=AbsencesHrOnlyAlignmentSeeder --force`.
 *
 * Every permission of the Assenze module (requests, types, company closures)
 * is taken from every role but KEPT_ROLES and from every direct grant. The
 * kept roles are untouched. Re-running it restores this alignment.
 */
class AbsencesHrOnlyAlignmentSeeder extends Seeder
{
    private const string GUARD = 'web';

    /** The resources whose permissions make up the Assenze module. */
    public const array RESOURCES = ['absence-requests', 'absence-types', 'company-closures'];

    /** The roles that keep the module: the HR office and the administrators. */
    public const array KEPT_ROLES = [
        HrOfficeRoleCatalogue::ROLE,
        DepartmentRoleCatalogue::HUMAN_RESOURCES,
        DepartmentRoleCatalogue::HUMAN_RESOURCES.DepartmentRoleCatalogue::SENIOR_SUFFIX,
        OperatorRoleCatalogue::ADMIN_ROLE,
        RoleAssignmentGuard::PRIVILEGED_ROLE,
    ];

    public function run(): void
    {
        $permissionIds = $this->modulePermissionIds();

        $revokedRoles = DB::transaction(function () use ($permissionIds): Collection {
            // Step 1: the roles outside KEPT_ROLES that hold any module permission
            $roles = Role::query()
                ->where('guard_name', self::GUARD)
                ->whereNotIn('name', self::KEPT_ROLES)
                ->whereHas('permissions', fn ($query) => $query->whereIn('permissions.id', $permissionIds))
                ->get();

            // Step 2: take the module from them and from every direct grant
            foreach ($roles as $role) {
                $role->permissions()->detach($permissionIds);
            }
            DB::table(config('permission.table_names.model_has_permissions'))->whereIn('permission_id', $permissionIds)->delete();

            return $roles->pluck('name');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Assenze tolte a '.$revokedRoles->count().' ruoli: '.$revokedRoles->implode(', '));
    }

    /**
     * @return Collection<int, int>
     */
    private function modulePermissionIds(): Collection
    {
        return Permission::query()
            ->where('guard_name', self::GUARD)
            ->where(function ($query): void {
                foreach (self::RESOURCES as $resource) {
                    $query->orWhere('name', 'like', $resource.'.%');
                }
            })
            ->pluck('id');
    }
}
