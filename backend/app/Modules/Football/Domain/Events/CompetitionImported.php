<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Events;

/**
 * A competition's teams and squads were just fetched from the provider and stored.
 */
final readonly class CompetitionImported
{
    public function __construct(
        public int $competitionId,
        public int $teamsCount,
    ) {}
}
