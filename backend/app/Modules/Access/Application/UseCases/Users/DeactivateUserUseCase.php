<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\UseCases\Users;

use App\Modules\Access\Application\Services\AdministratorGuard;
use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Domain\Contracts\UserSessionTerminatorInterface;
use App\Modules\Access\Domain\Exceptions\CannotDeactivateOwnAccountException;
use App\Modules\Access\Domain\Exceptions\LastAdministratorException;
use App\Modules\Access\Infrastructure\Models\User;

/**
 * Deactivated users keep their data but cannot log in, and their open sessions end immediately.
 */
final readonly class DeactivateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AdministratorGuard $administrators,
        private UserSessionTerminatorInterface $sessions,
    ) {}

    /**
     * @throws CannotDeactivateOwnAccountException
     * @throws LastAdministratorException
     */
    public function execute(int $userId, User $actingUser): User
    {
        $user = $this->users->getById($userId);

        if ($user->is($actingUser)) {
            throw new CannotDeactivateOwnAccountException;
        }

        $this->administrators->ensureCanLoseAdminStatus($user);

        $user = $this->users->setActive($user, false);
        $this->sessions->terminateAllSessions($user);

        return $user;
    }
}
