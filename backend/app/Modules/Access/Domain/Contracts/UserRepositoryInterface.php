<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\Contracts;

use App\Modules\Access\Domain\DTOs\UserData;
use App\Modules\Access\Domain\DTOs\UserFilters;
use App\Modules\Access\Infrastructure\Models\User;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    /**
     * @throws ResourceNotFoundException
     */
    public function getById(int $id): User;

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(UserFilters $filters): LengthAwarePaginator;

    public function create(UserData $data): User;

    public function update(User $user, UserData $data): User;

    public function setActive(User $user, bool $active): User;

    /**
     * Active users holding the given role, optionally ignoring one user.
     */
    public function countActiveWithRole(string $role, ?int $exceptUserId = null): int;
}
