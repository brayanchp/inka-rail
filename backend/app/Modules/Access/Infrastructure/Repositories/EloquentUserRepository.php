<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Repositories;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Infrastructure\Models\User;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', mb_strtolower($email))->first();
    }
}
