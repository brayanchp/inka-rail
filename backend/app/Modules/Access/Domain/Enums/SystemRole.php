<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Enums;

/**
 * Roles that always exist. They cannot be renamed, edited or deleted,
 * so the platform can never be left without an administrator or a read only profile.
 */
enum SystemRole: string
{
    case Admin = 'admin';
    case Viewer = 'viewer';

    /**
     * @return list<PermissionName>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => PermissionName::cases(),
            self::Viewer => PermissionName::readOnly(),
        };
    }

    public static function isSystem(string $roleName): bool
    {
        return self::tryFrom($roleName) !== null;
    }
}
