<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Database\Seeders;

use App\Modules\Access\Domain\Enums\PermissionName;
use App\Modules\Access\Domain\Enums\SystemRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Syncs the permission catalog and the system roles from the domain enums.
 * Idempotent: new permissions added to the enum appear on the next boot.
 */
final class RolesAndPermissionsSeeder extends Seeder
{
    private const string GUARD = 'api';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, self::GUARD);
        }

        foreach (SystemRole::cases() as $systemRole) {
            Role::findOrCreate($systemRole->value, self::GUARD)
                ->syncPermissions(array_map(fn (PermissionName $p) => $p->value, $systemRole->permissions()));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
