<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Exceptions;

use App\Shared\Domain\Exceptions\DomainException;

final class ProtectedRoleException extends DomainException
{
    public function __construct(private readonly string $role)
    {
        parent::__construct(sprintf('The system role "%s" cannot be modified or deleted.', $role));
    }

    public function errorCode(): string
    {
        return 'role_protected';
    }

    public function details(): array
    {
        return ['role' => $this->role];
    }
}
