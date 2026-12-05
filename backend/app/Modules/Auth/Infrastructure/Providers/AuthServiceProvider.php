<?php

declare(strict_types=1);

namespace App\Modules\Auth\Infrastructure\Providers;

use App\Modules\Access\Domain\Contracts\UserSessionTerminatorInterface;
use App\Modules\Auth\Domain\Contracts\TokenIssuerInterface;
use App\Modules\Auth\Infrastructure\Services\PassportTokenIssuer;
use App\Shared\Infrastructure\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Passport\Passport;

/**
 * Auth module: login, logout and the authenticated user's profile (Passport tokens).
 */
final class AuthServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TokenIssuerInterface::class => PassportTokenIssuer::class,
        UserSessionTerminatorInterface::class => PassportTokenIssuer::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Passport::personalAccessTokensExpireIn(
            now()->addMinutes((int) config('auth.token_ttl_minutes')),
        );

        // Brute force protection: attempts are counted per email and IP.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(
            (int) config('auth.login_attempts_per_minute'),
        )->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
