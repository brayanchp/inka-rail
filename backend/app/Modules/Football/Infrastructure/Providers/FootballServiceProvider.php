<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Providers;

use App\Modules\Football\Application\Services\SyncPolicy;
use App\Modules\Football\Domain\Contracts\CompetitionRepositoryInterface;
use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Domain\Contracts\TeamRepositoryInterface;
use App\Modules\Football\Domain\Events\CompetitionImported;
use App\Modules\Football\Infrastructure\Console\SyncPlayerDetailsCommand;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataClient;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataMapper;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataRateLimiter;
use App\Modules\Football\Infrastructure\Listeners\QueuePlayerDetailsSync;
use App\Modules\Football\Infrastructure\Repositories\EloquentCompetitionRepository;
use App\Modules\Football\Infrastructure\Repositories\EloquentPlayerRepository;
use App\Modules\Football\Infrastructure\Repositories\EloquentTeamRepository;
use App\Shared\Infrastructure\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Event;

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
            (int) config('services.football_data.reserved_for_users_per_minute'),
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

    public function boot(): void
    {
        parent::boot();

        // Event driven: importing a competition schedules the background sync of its players.
        Event::listen(CompetitionImported::class, QueuePlayerDetailsSync::class);

        if ($this->app->runningInConsole()) {
            $this->commands([SyncPlayerDetailsCommand::class]);
        }
    }
}
