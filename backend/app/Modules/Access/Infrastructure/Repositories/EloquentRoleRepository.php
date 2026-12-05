<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Repositories;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\DTOs\RoleData;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Roles are stored with spatie/laravel-permission, always under the API guard.
 */
final class EloquentRoleRepository implements RoleRepositoryInterface
{
    private const string GUARD = 'api';

    public function all(): Collection
    {
        return Role::query()
            ->where('guard_name', self::GUARD)
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    public function getById(int $id): Role
    {
        return Role::query()
            ->where('guard_name', self::GUARD)
            ->with('permissions')
            ->withCount('users')
            ->find($id)
            ?? throw new ResourceNotFoundException('role', $id);
    }

    public function create(RoleData $data): Role
    {
        return DB::transaction(function () use ($data): Role {
            $role = Role::create(['name' => $data->name, 'guard_name' => self::GUARD]);
            $role->syncPermissions($data->permissions);

            return $this->getById($role->id);
        });
    }

    public function update(Role $role, RoleData $data): Role
    {
        return DB::transaction(function () use ($role, $data): Role {
            $role->update(['name' => $data->name]);
            $role->syncPermissions($data->permissions);

            return $this->getById($role->id);
        });
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    public function hasUsers(Role $role): bool
    {
        return $role->users()->exists();
    }
}
