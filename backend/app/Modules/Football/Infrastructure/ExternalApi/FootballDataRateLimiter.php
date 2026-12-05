<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\ExternalApi;

use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Client side guard for the football-data.org quota (10 requests/minute on the free plan).
 *
 * Two layers, so the API never answers 429 to us:
 *  1. Our own counter: at most N requests per 60 seconds (shared by all PHP workers via cache).
 *  2. The provider's own counter: when its headers say there is nothing left, or it answers 429,
 *     every request is blocked until its reset time.
 * A blocked request fails fast with ExternalRateLimitExceededException instead of waiting.
 */
final class FootballDataRateLimiter
{
    private const string COUNTER_KEY = 'football-data:requests';

    private const string BLOCKED_UNTIL_KEY = 'football-data:blocked-until';

    private const int WINDOW_SECONDS = 60;

    /**
     * @param  int  $reservedForUsers  requests per minute that background work can never take,
     *                                 so people browsing the SPA always have quota left
     */
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Cache $cache,
        private readonly int $maxRequestsPerMinute,
        private readonly int $reservedForUsers = 0,
    ) {}

    /**
     * Reserves one request or throws if the quota is used up.
     *
     * @param  bool  $background  background jobs stop earlier, leaving the reserved quota to users
     *
     * @throws ExternalRateLimitExceededException
     */
    public function acquire(bool $background = false): void
    {
        $blockedFor = $this->secondsBlocked();

        if ($blockedFor > 0) {
            throw new ExternalRateLimitExceededException(FootballDataClient::SERVICE, $blockedFor);
        }

        $limit = $background
            ? max(1, $this->maxRequestsPerMinute - $this->reservedForUsers)
            : $this->maxRequestsPerMinute;

        if ($this->limiter->tooManyAttempts(self::COUNTER_KEY, $limit)) {
            throw new ExternalRateLimitExceededException(
                FootballDataClient::SERVICE,
                max(1, $this->limiter->availableIn(self::COUNTER_KEY)),
            );
        }

        $this->limiter->hit(self::COUNTER_KEY, self::WINDOW_SECONDS);
    }

    /**
     * Applies what the provider says about the remaining quota.
     */
    public function syncWithProvider(?int $remainingRequests, ?int $resetInSeconds): void
    {
        if ($remainingRequests !== null && $remainingRequests <= 0) {
            $this->blockFor($resetInSeconds ?? self::WINDOW_SECONDS);
        }
    }

    public function blockFor(int $seconds): void
    {
        $seconds = max(1, $seconds);
        $this->cache->put(self::BLOCKED_UNTIL_KEY, time() + $seconds, $seconds);
    }

    private function secondsBlocked(): int
    {
        $blockedUntil = (int) $this->cache->get(self::BLOCKED_UNTIL_KEY, 0);

        return max(0, $blockedUntil - time());
    }
}
