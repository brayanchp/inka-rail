<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base provider for every module in app/Modules/{Module}.
 *
 * Convention (provider lives in {Module}/Infrastructure/Providers):
 *  - Contract => implementation pairs go in the native $bindings / $singletons properties.
 *  - Migrations are loaded from {Module}/Infrastructure/Database/Migrations.
 *  - Routes are loaded from {Module}/Presentation/Http/routes.php with the "api" middleware group.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadModuleMigrations();
        $this->loadModuleRoutes();
    }

    protected function modulePath(string $path = ''): string
    {
        $root = dirname((string) (new ReflectionClass(static::class))->getFileName(), 3);

        return $path === '' ? $root : $root.DIRECTORY_SEPARATOR.$path;
    }

    private function loadModuleMigrations(): void
    {
        $migrations = $this->modulePath('Infrastructure/Database/Migrations');

        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    private function loadModuleRoutes(): void
    {
        $routes = $this->modulePath('Presentation/Http/routes.php');

        if ($this->app->routesAreCached() || ! is_file($routes)) {
            return;
        }

        Route::middleware('api')->group($routes);
    }
}
