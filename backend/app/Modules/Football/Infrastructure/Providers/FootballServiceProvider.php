<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Providers;

use App\Shared\Infrastructure\Providers\ModuleServiceProvider;

/**
 * Football module: competitions, teams and players synced from football-data.org.
 */
final class FootballServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
