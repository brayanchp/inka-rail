<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Contracts;

use App\Modules\Football\Domain\DTOs\CompetitionData;
use App\Modules\Football\Domain\DTOs\CompetitionImport;
use App\Modules\Football\Infrastructure\Models\Competition;
use DateTimeInterface;
use Illuminate\Support\Collection;

interface CompetitionRepositoryInterface
{
    /**
     * Competitions that came in the provider's list, ordered by area and name.
     *
     * @return Collection<int, Competition>
     */
    public function listed(): Collection;

    /**
     * When the competitions list was last synced (null = never).
     */
    public function lastListedAt(): ?DateTimeInterface;

    /**
     * @param  list<CompetitionData>  $competitions
     */
    public function saveListed(array $competitions, DateTimeInterface $syncedAt): void;

    /**
     * @param  string  $identifier  football-data id or code
     */
    public function findByIdOrCode(string $identifier): ?Competition;

    /**
     * Upserts the competition, its teams and squads without duplicating anything.
     */
    public function saveImport(CompetitionImport $import, DateTimeInterface $syncedAt): Competition;

    /**
     * Loads the teams (with their player count) of a competition.
     */
    public function withTeams(Competition $competition): Competition;
}
