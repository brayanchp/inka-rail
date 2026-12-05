<?php

declare(strict_types=1);

namespace App\Modules\Access\Application\Services;

use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Domain\Exceptions\LastAdministratorException;
use App\Modules\Access\Infrastructure\Models\User;

/**
 * Guarantees the platform always keeps at least one active administrator.
 */
final readonly class AdministratorGuard
{
    public function __construct(private UserRepositoryInterface $users) {}

    /**
     * Call before a change that would make $user stop being an active administrator.
     *
     * @throws LastAdministratorException
     */
    public function ensureCanLoseAdminStatus(User $user): void
    {
        if (! $this->isActiveAdmin($user)) {
            return;
        }

        $otherAdmins = $this->users->countActiveWithRole(SystemRole::Admin->value, exceptUserId: $user->id);

        if ($otherAdmins === 0) {
            throw new LastAdministratorException;
        }
    }

    private function isActiveAdmin(User $user): bool
    {
        return $user->isActive() && $user->hasRole(SystemRole::Admin->value);
    }
}
