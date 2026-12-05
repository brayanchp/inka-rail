<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Listeners;

use App\Modules\Football\Domain\Events\CompetitionImported;
use App\Modules\Football\Infrastructure\Jobs\SyncPlayerDetailsJob;

/**
 * After a competition is imported, its players' shirt numbers are fetched in the background.
 */
final class QueuePlayerDetailsSync
{
    public function handle(CompetitionImported $event): void
    {
        SyncPlayerDetailsJob::dispatch();
    }
}
