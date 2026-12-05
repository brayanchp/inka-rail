<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\UseCases;

use App\Modules\Access\Infrastructure\Models\User;
use App\Modules\Auth\Domain\Contracts\TokenIssuerInterface;

final readonly class LogoutUseCase
{
    public function __construct(private TokenIssuerInterface $tokens) {}

    public function execute(User $user): void
    {
        $this->tokens->revokeCurrent($user);
    }
}
