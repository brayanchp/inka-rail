<?php

use App\Modules\Access\Infrastructure\Providers\AccessServiceProvider;
use App\Modules\Auth\Infrastructure\Providers\AuthServiceProvider;
use App\Modules\Football\Infrastructure\Providers\FootballServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AccessServiceProvider::class,
    AuthServiceProvider::class,
    FootballServiceProvider::class,
];
