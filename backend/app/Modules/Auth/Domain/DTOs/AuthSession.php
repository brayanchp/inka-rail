<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\DTOs;

use App\Modules\Access\Infrastructure\Models\User;

/**
 * Result of a successful login: who logged in and the token they must send.
 */
final readonly class AuthSession
{
    public function __construct(
        public User $user,
        public IssuedToken $token,
    ) {}
}
