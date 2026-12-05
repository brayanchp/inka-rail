<?php

use App\Shared\Presentation\Http\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // API routes live in each module (Presentation/Http/routes.php) and are
        // registered by its ModuleServiceProvider, without the "/api" prefix.
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // There is no login page to redirect to: unauthenticated requests get a JSON 401.
        $middleware->redirectGuestsTo(fn () => null);

        // Server side authorization: routes declare the permission they need.
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pure JSON API: every error uses the same format.
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->render(
            fn (Throwable $e, Request $request) => app(ApiExceptionRenderer::class)->render($e),
        );
    })->create();
