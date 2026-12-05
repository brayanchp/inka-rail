<?php

declare(strict_types=1);

namespace App\Modules\Auth\Infrastructure\Providers;

use App\Shared\Infrastructure\Providers\ModuleServiceProvider;

/**
 * Auth module: login, logout and the authenticated user's profile (Passport tokens).
 */
final class AuthServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
