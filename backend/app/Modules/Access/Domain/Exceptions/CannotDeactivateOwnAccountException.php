<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Exceptions;

use App\Shared\Domain\Exceptions\DomainException;

final class CannotDeactivateOwnAccountException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You cannot deactivate your own account.');
    }

    public function errorCode(): string
    {
        return 'cannot_deactivate_self';
    }
}
