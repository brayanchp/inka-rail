<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Providers;

use App\Shared\Infrastructure\Providers\ModuleServiceProvider;

/**
 * Access module: users, roles and permissions (ACL).
 */
final class AccessServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
