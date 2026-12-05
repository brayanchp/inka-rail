<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Resources;

use App\Modules\Football\Domain\DTOs\DataFreshness;

/**
 * "meta" block that tells the SPA where the data came from, e.g.
 * { "source": "database", "synced_at": "...", "stale": true, "warning": "external_rate_limit_exceeded" }
 */
final class FreshnessMeta
{
    /**
     * @return array{meta: array<string, mixed>}
     */
    public static function from(DataFreshness $freshness): array
    {
        return ['meta' => [
            'source' => $freshness->source->value,
            'synced_at' => $freshness->syncedAt?->format(DATE_ATOM),
            'stale' => $freshness->isStale(),
            'warning' => $freshness->warning,
        ]];
    }
}
