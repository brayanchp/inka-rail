<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Application\Results\CompetitionListResult;
use App\Modules\Football\Application\Services\SyncPolicy;
use App\Modules\Football\Domain\Contracts\CompetitionRepositoryInterface;
use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\DTOs\DataFreshness;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use Carbon\CarbonImmutable;

/**
 * GET /competitions. Stored first: the provider is only called when the stored list is
 * older than the TTL. If the provider fails, the stored list is served with a warning.
 */
final readonly class ListCompetitionsUseCase
{
    public function __construct(
        private CompetitionRepositoryInterface $competitions,
        private FootballDataProviderInterface $provider,
        private SyncPolicy $syncPolicy,
    ) {}

    /**
     * @throws ExternalRateLimitExceededException|ExternalServiceUnavailableException only when nothing is stored yet
     */
    public function execute(): CompetitionListResult
    {
        $lastSync = $this->competitions->lastListedAt();

        if ($this->syncPolicy->isFresh($lastSync)) {
            return new CompetitionListResult($this->competitions->listed(), DataFreshness::stored($lastSync));
        }

        try {
            $now = CarbonImmutable::now();
            $this->competitions->saveListed($this->provider->fetchCompetitions(), $now);

            return new CompetitionListResult($this->competitions->listed(), DataFreshness::live($now));
        } catch (ExternalRateLimitExceededException|ExternalServiceUnavailableException $e) {
            if ($lastSync === null) {
                throw $e;
            }

            return new CompetitionListResult(
                $this->competitions->listed(),
                DataFreshness::stored($lastSync, warning: $e->errorCode()),
            );
        }
    }
}
