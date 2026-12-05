<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Roles;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

final readonly class ListRolesUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    /**
     * @return Collection<int, Role>
     */
    public function execute(): Collection
    {
        return $this->roles->all();
    }
}
