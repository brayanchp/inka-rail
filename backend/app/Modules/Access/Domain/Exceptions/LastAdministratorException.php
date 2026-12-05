<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Exceptions;

use App\Shared\Domain\Exceptions\ConflictException;

/**
 * The platform must always keep at least one active administrator.
 */
final class LastAdministratorException extends ConflictException
{
    public function __construct()
    {
        parent::__construct('This is the last active administrator; the change would leave the platform without one.');
    }

    public function errorCode(): string
    {
        return 'last_administrator';
    }
}
