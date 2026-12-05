<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Roles;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\DTOs\RoleData;
use Spatie\Permission\Models\Role;

final readonly class CreateRoleUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    public function execute(RoleData $data): Role
    {
        return $this->roles->create($data);
    }
}
