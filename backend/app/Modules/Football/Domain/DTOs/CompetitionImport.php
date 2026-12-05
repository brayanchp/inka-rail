<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

/**
 * A competition with all its teams and their squads, fetched in a single provider request.
 */
final readonly class CompetitionImport
{
    /**
     * @param  list<TeamData>  $teams
     */
    public function __construct(
        public CompetitionData $competition,
        public array $teams,
    ) {}
}
