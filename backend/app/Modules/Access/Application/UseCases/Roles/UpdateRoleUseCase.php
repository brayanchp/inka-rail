<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Roles;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\DTOs\RoleData;
use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Domain\Exceptions\ProtectedRoleException;
use Spatie\Permission\Models\Role;

final readonly class UpdateRoleUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    /**
     * @throws ProtectedRoleException
     */
    public function execute(int $roleId, RoleData $data): Role
    {
        $role = $this->roles->getById($roleId);

        if (SystemRole::isSystem($role->name)) {
            throw new ProtectedRoleException($role->name);
        }

        return $this->roles->update($role, $data);
    }
}
