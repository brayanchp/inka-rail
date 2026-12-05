<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Exceptions;

use App\Shared\Domain\Exceptions\ConflictException;

final class RoleInUseException extends ConflictException
{
    public function __construct(private readonly string $role)
    {
        parent::__construct(sprintf('The role "%s" is assigned to users; reassign them before deleting it.', $role));
    }

    public function errorCode(): string
    {
        return 'role_in_use';
    }

    public function details(): array
    {
        return ['role' => $this->role];
    }
}
