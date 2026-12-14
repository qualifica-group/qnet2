<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Spec 0460, D-4: `time-entries.viewCost` goes to every role that already
 * sees the hourly cost of the people (`users.manageCompensation`). A fresh
 * installation (no such permission) is left to permissions:sync.
 */
return new class extends Migration
{
    private const string PERMISSION = 'time-entries.viewCost';

    private const string REQUIRED_PERMISSION = 'users.manageCompensation';

    private const string GUARD = 'web';

    public function up(): void
    {
        if (! DB::table('permissions')->where('name', self::REQUIRED_PERMISSION)->where('guard_name', self::GUARD)->exists()) {
            return;
        }

        // Step 1: the roles that see the hourly cost today.
        $roleIds = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('permissions.name', self::REQUIRED_PERMISSION)
            ->where('permissions.guard_name', self::GUARD)
            ->pluck('role_has_permissions.role_id')
            ->all();

        // Step 2: the permission, unless permissions:sync already created it.
        $permissionId = DB::table('permissions')->where('name', self::PERMISSION)->where('guard_name', self::GUARD)->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => self::PERMISSION,
                'guard_name' => self::GUARD,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // Step 3: the grant.
        foreach ($roleIds as $roleId) {
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', self::PERMISSION)->where('guard_name', self::GUARD)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
