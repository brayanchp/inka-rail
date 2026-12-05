<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Roles;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

final readonly class GetRoleUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    public function execute(int $roleId): Role
    {
        return $this->roles->getById($roleId);
    }
}
