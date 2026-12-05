<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Providers;

use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\Contracts\UserRepositoryInterface;
use App\Modules\Access\Infrastructure\Repositories\EloquentRoleRepository;
use App\Modules\Access\Infrastructure\Repositories\EloquentUserRepository;
use App\Shared\Infrastructure\Providers\ModuleServiceProvider;

/**
 * Access module: users, roles and permissions (ACL).
 *
 * UserSessionTerminatorInterface is bound by the Auth module, which owns the tokens.
 */
final class AccessServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        UserRepositoryInterface::class => EloquentUserRepository::class,
        RoleRepositoryInterface::class => EloquentRoleRepository::class,
    ];
}
