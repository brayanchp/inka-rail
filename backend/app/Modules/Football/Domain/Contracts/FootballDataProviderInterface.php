<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Contracts;

use App\Modules\Football\Domain\DTOs\CompetitionData;
use App\Modules\Football\Domain\DTOs\CompetitionImport;
use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\Exceptions\CompetitionNotAvailableException;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;

/**
 * Source of football data (football-data.org). The only door to the external API.
 *
 * @throws ExternalRateLimitExceededException when the request quota is used up
 * @throws ExternalServiceUnavailableException when the provider cannot be reached or fails
 */
interface FootballDataProviderInterface
{
    /**
     * @return list<CompetitionData>
     */
    public function fetchCompetitions(): array;

    /**
     * Competition plus all its teams and squads, in one request.
     *
     * @param  string  $competition  football-data id or code (e.g. "2021" or "PL")
     *
     * @throws ResourceNotFoundException
     * @throws CompetitionNotAvailableException
     */
    public function fetchCompetitionTeams(string $competition): CompetitionImport;

    /**
     * Full details of one player (the only source of the shirt number on the free plan).
     * Meant for background work: it never uses the quota reserved for users.
     *
     * @throws ResourceNotFoundException
     */
    public function fetchPlayer(int $playerId): PlayerData;
}
