<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\UseCases;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Auth\Domain\Contracts\TokenIssuerInterface;
use App\Modules\Auth\Domain\DTOs\AuthSession;
use App\Modules\Auth\Domain\DTOs\LoginCredentials;
use App\Modules\Auth\Domain\Exceptions\InactiveAccountException;
use App\Modules\Auth\Domain\Exceptions\InvalidCredentialsException;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class LoginUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private Hasher $hasher,
        private TokenIssuerInterface $tokens,
    ) {}

    /**
     * @throws InvalidCredentialsException
     * @throws InactiveAccountException
     */
    public function execute(LoginCredentials $credentials): AuthSession
    {
        $user = $this->users->findByEmail($credentials->email);

        if ($user === null || ! $this->hasher->check($credentials->password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        if (! $user->isActive()) {
            throw new InactiveAccountException;
        }

        return new AuthSession($user, $this->tokens->issueFor($user));
    }
}
