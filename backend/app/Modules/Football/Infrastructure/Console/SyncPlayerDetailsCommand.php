<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Console;

use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Infrastructure\Jobs\SyncPlayerDetailsJob;
use Illuminate\Console\Command;

/**
 * Manual trigger for the background sync (it also runs on its own after each import).
 */
final class SyncPlayerDetailsCommand extends Command
{
    protected $signature = 'football:sync-player-details';

    protected $description = 'Queue the background sync of player details (shirt numbers) from football-data.org';

    public function handle(PlayerRepositoryInterface $players): int
    {
        $pending = $players->countPendingDetails();

        if ($pending === 0) {
            $this->info('Every player already has its details.');

            return self::SUCCESS;
        }

        SyncPlayerDetailsJob::dispatch();
        $this->info("Queued: {$pending} player(s) pending. The queue worker processes them within the API quota.");

        return self::SUCCESS;
    }
}
