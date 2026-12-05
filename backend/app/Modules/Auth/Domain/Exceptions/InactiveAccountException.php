<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\Exceptions;

use App\Shared\Domain\Exceptions\AccessDeniedException;

final class InactiveAccountException extends AccessDeniedException
{
    public function __construct()
    {
        parent::__construct('This account has been deactivated. Contact an administrator.');
    }

    public function errorCode(): string
    {
        return 'account_inactive';
    }
}
