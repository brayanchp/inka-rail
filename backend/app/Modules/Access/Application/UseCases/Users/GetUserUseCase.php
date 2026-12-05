<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Users;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Infrastructure\Models\User;

final readonly class GetUserUseCase
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function execute(int $userId): User
    {
        return $this->users->getById($userId);
    }
}
