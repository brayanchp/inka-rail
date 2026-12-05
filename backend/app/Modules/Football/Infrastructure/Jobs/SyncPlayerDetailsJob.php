<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Jobs;

use App\Modules\Football\Application\UseCases\SyncPlayerDetailsUseCase;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Background sync of player details (shirt numbers), paced by the football-data quota.
 *
 * Unique: one run handles every pending player of every competition, so extra
 * dispatches while it is queued are ignored. After each batch the job puts itself
 * back on the queue, waiting for the quota when it ran out.
 */
final class SyncPlayerDetailsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const int BATCH_SIZE = 20;

    /** Keeps re-queueing until every player is done; it never fails on quota. */
    public int $tries = 0;

    public int $maxExceptions = 3;

    public int $uniqueFor = 3600;

    public function handle(SyncPlayerDetailsUseCase $syncPlayerDetails): void
    {
        $result = $syncPlayerDetails->execute(self::BATCH_SIZE);

        if (! $result->isFinished()) {
            $this->release($result->retryAfterSeconds ?? 1);
        }
    }
}
