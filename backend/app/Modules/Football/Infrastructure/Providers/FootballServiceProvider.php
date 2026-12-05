<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Providers;

use App\Modules\Football\Application\Services\SyncPolicy;
use App\Modules\Football\Domain\Contracts\CompetitionRepositoryInterface;
use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Domain\Contracts\TeamRepositoryInterface;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataClient;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataMapper;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataRateLimiter;
use App\Modules\Football\Infrastructure\Repositories\EloquentCompetitionRepository;
use App\Modules\Football\Infrastructure\Repositories\EloquentPlayerRepository;
use App\Modules\Football\Infrastructure\Repositories\EloquentTeamRepository;
use App\Shared\Infrastructure\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;

/**
 * Football module: competitions, teams and players synced from football-data.org.
 */
final class FootballServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CompetitionRepositoryInterface::class => EloquentCompetitionRepository::class,
        TeamRepositoryInterface::class => EloquentTeamRepository::class,
        PlayerRepositoryInterface::class => EloquentPlayerRepository::class,
    ];

    public function register(): void
    {
        $this->app->bind(SyncPolicy::class, fn () => new SyncPolicy(
            (int) config('services.football_data.sync_ttl_minutes'),
        ));

        $this->app->bind(FootballDataRateLimiter::class, fn (Application $app) => new FootballDataRateLimiter(
            $app->make(RateLimiter::class),
            $app->make('cache.store'),
            (int) config('services.football_data.requests_per_minute'),
        ));

        $this->app->bind(FootballDataProviderInterface::class, fn (Application $app) => new FootballDataClient(
            http: $app->make(Http::class),
            rateLimiter: $app->make(FootballDataRateLimiter::class),
            mapper: $app->make(FootballDataMapper::class),
            logger: $app->make('log'),
            baseUrl: (string) config('services.football_data.url'),
            token: config('services.football_data.token'),
            timeoutSeconds: (int) config('services.football_data.timeout'),
        ));
    }
}
