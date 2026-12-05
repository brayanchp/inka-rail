<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Permissions;

use App\Modules\Access\Domain\Enums\PermissionName;

/**
 * Permissions are a fixed catalog defined in code: roles combine them, users never create them.
 */
final readonly class ListPermissionsUseCase
{
    /**
     * @return list<PermissionName>
     */
    public function execute(): array
    {
        return PermissionName::cases();
    }
}
