<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Infrastructure\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Access\Infrastructure\Models\User;
use Laravel\Passport\Passport;

trait InteractsWithAccess
{
    protected function seedRolesAndPermissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(SystemRole|string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role instanceof SystemRole ? $role->value : $role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function actingAsRole(SystemRole|string $role, array $attributes = []): User
    {
        $user = $this->userWithRole($role, $attributes);
        Passport::actingAs($user, guard: 'api');

        return $user;
    }
}
