<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Contracts;

use App\Modules\Access\Infrastructure\Models\User;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;
}
