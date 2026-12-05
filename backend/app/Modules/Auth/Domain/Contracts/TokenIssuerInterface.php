<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\Contracts;

use App\Modules\Access\Infrastructure\Models\User;
use App\Modules\Auth\Domain\DTOs\IssuedToken;

/**
 * Issues and revokes the access tokens used by the SPA.
 */
interface TokenIssuerInterface
{
    public function issueFor(User $user): IssuedToken;

    /**
     * Revokes the token the user is authenticated with in the current request.
     */
    public function revokeCurrent(User $user): void;
}
