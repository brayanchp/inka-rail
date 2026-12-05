<?php

use App\Modules\Access\Domain\Enums\PermissionName as P;
use App\Modules\Football\Presentation\Http\Controllers\CompetitionController;
use App\Modules\Football\Presentation\Http\Controllers\PlayerController;
use App\Modules\Football\Presentation\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

/**
 * The five endpoints required by the spec, with their exact paths.
 * GET /competitions/{id} stores teams and players, so it needs the "import" permission.
 */
$can = fn (P $permission): string => 'permission:'.$permission->value;

Route::middleware('auth:api')->group(function () use ($can): void {
    Route::get('/competitions', [CompetitionController::class, 'index'])
        ->middleware($can(P::CompetitionsView))
        ->name('competitions.index');

    Route::get('/competitions/{competition}', [CompetitionController::class, 'show'])
        ->where('competition', '[A-Za-z0-9]{1,10}')
        ->middleware($can(P::CompetitionsImport))
        ->name('competitions.show');

    Route::get('/team', [TeamController::class, 'index'])
        ->middleware($can(P::TeamsView))
        ->name('teams.index');

    Route::get('/team/{team}', [TeamController::class, 'show'])
        ->whereNumber('team')
        ->middleware($can(P::TeamsView))
        ->name('teams.show');

    Route::get('/players', [PlayerController::class, 'index'])
        ->middleware($can(P::PlayersView))
        ->name('players.index');
});
