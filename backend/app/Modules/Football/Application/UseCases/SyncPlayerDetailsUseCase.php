<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Application\Results\PlayerDetailsSyncResult;
use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Carbon\CarbonImmutable;

/**
 * Fills the shirt number (and finer position) of imported players, one provider request each.
 * Runs in the background and stops as soon as the quota it may use is gone; the caller retries later.
 */
final readonly class SyncPlayerDetailsUseCase
{
    private const int RETRY_WHEN_UNAVAILABLE = 60;

    public function __construct(
        private PlayerRepositoryInterface $players,
        private FootballDataProviderInterface $provider,
    ) {}

    public function execute(int $batchSize): PlayerDetailsSyncResult
    {
        $synced = 0;
        $retryAfter = null;

        foreach ($this->players->idsPendingDetails($batchSize) as $playerId) {
            try {
                $details = $this->provider->fetchPlayer($playerId);
            } catch (ResourceNotFoundException) {
                $details = null;
            } catch (ExternalRateLimitExceededException $e) {
                $retryAfter = $e->retryAfterSeconds();
                break;
            } catch (ExternalServiceUnavailableException) {
                $retryAfter = self::RETRY_WHEN_UNAVAILABLE;
                break;
            }

            $this->players->saveDetails($playerId, $details, CarbonImmutable::now());
            $synced++;
        }

        return new PlayerDetailsSyncResult($synced, $this->players->countPendingDetails(), $retryAfter);
    }
}
