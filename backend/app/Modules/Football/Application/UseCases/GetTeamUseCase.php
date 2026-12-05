<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Domain\Contracts\TeamRepositoryInterface;
use App\Modules\Football\Infrastructure\Models\Team;

/**
 * GET /team/{id}. Only stored data: a team that was never imported is a 404.
 */
final readonly class GetTeamUseCase
{
    public function __construct(private TeamRepositoryInterface $teams) {}

    public function execute(int $teamId): Team
    {
        return $this->teams->getById($teamId);
    }
}
