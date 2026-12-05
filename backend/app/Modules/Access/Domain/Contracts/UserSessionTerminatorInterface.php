<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Contracts;

use App\Modules\Access\Infrastructure\Models\User;

/**
 * Ends every active session of a user (e.g. when the account is deactivated).
 * Implemented by the Auth module, which owns the tokens.
 */
interface UserSessionTerminatorInterface
{
    public function terminateAllSessions(User $user): void;
}
