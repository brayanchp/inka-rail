<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Enums;

enum DataSource: string
{
    /** Just fetched from football-data.org and saved. */
    case Provider = 'football-data';

    /** Served from the local database without calling the provider. */
    case Database = 'database';
}
