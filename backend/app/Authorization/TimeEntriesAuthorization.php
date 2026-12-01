<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * ResourceAuthorization for the `time-entries` resource (Segnatempo, spec
 * 0122 D-8), registered only so its permissions are assignable from the Role
 * form (AssignablePermissionCatalogue): without it the module existed in the
 * menu and in the permission catalogue yet could be granted only by a seeder.
 * The segnatempo has no metadata-driven form, hence no field and no action.
 */
class TimeEntriesAuthorization extends AbstractResourceAuthorization
{
    public function resource(): string
    {
        return 'time-entries';
    }

    /**
     * @return array<int, FieldDefinition>
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function actions(): array
    {
        return [];
    }

    /**
     * @return array<string, FieldPermission>
     */
    protected function fieldPermissionCeiling(User $actor, ?Model $model): array
    {
        return [];
    }
}
