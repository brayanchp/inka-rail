<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Decides when stored data is still good enough to answer without calling the provider.
 * Football data changes slowly, so a long TTL saves most of the 10 requests per minute.
 */
final readonly class SyncPolicy
{
    public function __construct(private int $ttlMinutes) {}

    public function isFresh(?DateTimeInterface $syncedAt): bool
    {
        return $syncedAt !== null
            && CarbonImmutable::instance($syncedAt)->addMinutes($this->ttlMinutes)->isFuture();
    }
}
