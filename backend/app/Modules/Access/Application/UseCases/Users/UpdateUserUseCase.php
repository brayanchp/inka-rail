<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Users;

use App\Modules\Access\Application\Services\AdministratorGuard;
use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Domain\DTOs\UserData;
use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Domain\Exceptions\LastAdministratorException;
use App\Modules\Access\Infrastructure\Models\User;

final readonly class UpdateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AdministratorGuard $administrators,
    ) {}

    /**
     * @throws LastAdministratorException when the admin role is removed from the last administrator
     */
    public function execute(int $userId, UserData $data): User
    {
        $user = $this->users->getById($userId);

        if (! in_array(SystemRole::Admin->value, $data->roles, true)) {
            $this->administrators->ensureCanLoseAdminStatus($user);
        }

        return $this->users->update($user, $data);
    }
}
