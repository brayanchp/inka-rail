<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Contracts;

use App\Modules\Access\Domain\DTOs\RoleData;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

interface RoleRepositoryInterface
{
    /**
     * @return Collection<int, Role>
     */
    public function all(): Collection;

    /**
     * @throws ResourceNotFoundException
     */
    public function getById(int $id): Role;

    public function create(RoleData $data): Role;

    public function update(Role $role, RoleData $data): Role;

    public function delete(Role $role): void;

    public function hasUsers(Role $role): bool;
}
