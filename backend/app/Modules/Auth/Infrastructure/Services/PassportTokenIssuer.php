<?php

declare(strict_types=1);

namespace App\Modules\Auth\Infrastructure\Services;

use App\Modules\Access\Domain\Contracts\UserSessionTerminatorInterface;
use App\Modules\Access\Infrastructure\Models\User;
use App\Modules\Auth\Domain\Contracts\TokenIssuerInterface;
use App\Modules\Auth\Domain\DTOs\IssuedToken;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Token;

/**
 * Personal access tokens from Laravel Passport, one per login.
 */
final class PassportTokenIssuer implements TokenIssuerInterface, UserSessionTerminatorInterface
{
    private const string TOKEN_NAME = 'spa';

    public function issueFor(User $user): IssuedToken
    {
        $result = $user->createToken(self::TOKEN_NAME);

        return new IssuedToken(
            accessToken: $result->accessToken,
            expiresAt: $result->getToken()?->expires_at?->toDateTimeImmutable(),
        );
    }

    public function revokeCurrent(User $user): void
    {
        $token = $user->token();

        if ($token instanceof AccessToken || $token instanceof Token) {
            $token->revoke();
        }
    }

    public function terminateAllSessions(User $user): void
    {
        $user->tokens()->where('revoked', false)->update(['revoked' => true]);
    }
}
