<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Roles;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Domain\Exceptions\ProtectedRoleException;
use App\Modules\Access\Domain\Exceptions\RoleInUseException;

final readonly class DeleteRoleUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    /**
     * @throws ProtectedRoleException
     * @throws RoleInUseException
     */
    public function execute(int $roleId): void
    {
        $role = $this->roles->getById($roleId);

        if (SystemRole::isSystem($role->name)) {
            throw new ProtectedRoleException($role->name);
        }

        if ($this->roles->hasUsers($role)) {
            throw new RoleInUseException($role->name);
        }

        $this->roles->delete($role);
    }
}
