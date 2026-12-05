<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Users;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Domain\DTOs\UserFilters;
use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListUsersUseCase
{
    public function __construct(private UserRepositoryInterface $users) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function execute(UserFilters $filters): LengthAwarePaginator
    {
        return $this->users->paginate($filters);
    }
}
