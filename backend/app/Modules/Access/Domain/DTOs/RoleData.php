<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\DTOs;

final readonly class RoleData
{
    /**
     * @param  list<string>  $permissions  permission names (see PermissionName)
     */
    public function __construct(
        public string $name,
        public array $permissions,
    ) {}
}
