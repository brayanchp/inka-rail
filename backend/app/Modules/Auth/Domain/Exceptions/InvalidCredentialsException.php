<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\Exceptions;

use App\Shared\Domain\Exceptions\AuthenticationFailedException;

/**
 * Same message for unknown email and wrong password, so accounts cannot be enumerated.
 */
final class InvalidCredentialsException extends AuthenticationFailedException
{
    public function __construct()
    {
        parent::__construct('The email or password is incorrect.');
    }

    public function errorCode(): string
    {
        return 'invalid_credentials';
    }
}
