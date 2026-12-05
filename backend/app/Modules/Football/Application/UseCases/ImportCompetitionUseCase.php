<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Application\Results\CompetitionDetailResult;
use App\Modules\Football\Application\Services\SyncPolicy;
use App\Modules\Football\Domain\Contracts\CompetitionRepositoryInterface;
use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\DTOs\DataFreshness;
use App\Modules\Football\Domain\Events\CompetitionImported;
use App\Modules\Football\Domain\Exceptions\CompetitionNotAvailableException;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * GET /competitions/{id}. Returns the competition with its teams; querying it imports
 * its teams and players (one provider request) unless a recent import is stored.
 */
final readonly class ImportCompetitionUseCase
{
    public function __construct(
        private CompetitionRepositoryInterface $competitions,
        private FootballDataProviderInterface $provider,
        private SyncPolicy $syncPolicy,
        private Dispatcher $events,
    ) {}

    /**
     * @param  string  $identifier  football-data id or code (e.g. "2021" or "PL")
     *
     * @throws ResourceNotFoundException
     * @throws CompetitionNotAvailableException
     * @throws ExternalRateLimitExceededException|ExternalServiceUnavailableException only when it was never imported
     */
    public function execute(string $identifier): CompetitionDetailResult
    {
        $stored = $this->competitions->findByIdOrCode($identifier);
        $lastImport = $stored?->teams_synced_at;

        if ($stored !== null && $this->syncPolicy->isFresh($lastImport)) {
            return new CompetitionDetailResult($this->competitions->withTeams($stored), DataFreshness::stored($lastImport));
        }

        try {
            $now = CarbonImmutable::now();
            $import = $this->provider->fetchCompetitionTeams($identifier);
            $competition = $this->competitions->saveImport($import, $now);
            $this->events->dispatch(new CompetitionImported($competition->id, count($import->teams)));

            return new CompetitionDetailResult($this->competitions->withTeams($competition), DataFreshness::live($now));
        } catch (ExternalRateLimitExceededException|ExternalServiceUnavailableException $e) {
            if ($stored === null || $lastImport === null) {
                throw $e;
            }

            return new CompetitionDetailResult(
                $this->competitions->withTeams($stored),
                DataFreshness::stored($lastImport, warning: $e->errorCode()),
            );
        }
    }
}
