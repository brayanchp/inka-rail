<?php

use App\Modules\Access\Domain\Enums\PermissionName as P;
use App\Modules\Access\Presentation\Http\Controllers\PermissionController;
use App\Modules\Access\Presentation\Http\Controllers\RoleController;
use App\Modules\Access\Presentation\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/**
 * Every route declares the permission it needs; the check happens on the server,
 * whatever the SPA shows or hides.
 */
$can = fn (P $permission): string => 'permission:'.$permission->value;

Route::middleware('auth:api')->group(function () use ($can): void {
    Route::prefix('users')->whereNumber('user')->controller(UserController::class)->group(function () use ($can): void {
        Route::get('/', 'index')->middleware($can(P::UsersView))->name('users.index');
        Route::post('/', 'store')->middleware($can(P::UsersCreate))->name('users.store');
        Route::get('/{user}', 'show')->middleware($can(P::UsersView))->name('users.show');
        Route::put('/{user}', 'update')->middleware($can(P::UsersUpdate))->name('users.update');
        Route::patch('/{user}/deactivate', 'deactivate')->middleware($can(P::UsersChangeStatus))->name('users.deactivate');
        Route::patch('/{user}/activate', 'activate')->middleware($can(P::UsersChangeStatus))->name('users.activate');
    });

    Route::prefix('roles')->whereNumber('role')->controller(RoleController::class)->group(function () use ($can): void {
        Route::get('/', 'index')->middleware($can(P::RolesView))->name('roles.index');
        Route::post('/', 'store')->middleware($can(P::RolesCreate))->name('roles.store');
        Route::get('/{role}', 'show')->middleware($can(P::RolesView))->name('roles.show');
        Route::put('/{role}', 'update')->middleware($can(P::RolesUpdate))->name('roles.update');
        Route::delete('/{role}', 'destroy')->middleware($can(P::RolesDelete))->name('roles.destroy');
    });

    Route::get('/permissions', [PermissionController::class, 'index'])
        ->middleware($can(P::RolesView))
        ->name('permissions.index');
});
