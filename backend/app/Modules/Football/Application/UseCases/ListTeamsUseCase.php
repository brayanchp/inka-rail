<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Domain\Contracts\TeamRepositoryInterface;
use App\Modules\Football\Domain\DTOs\TeamFilters;
use App\Modules\Football\Infrastructure\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * GET /team. Only stored data: works even when football-data.org is down.
 */
final readonly class ListTeamsUseCase
{
    public function __construct(private TeamRepositoryInterface $teams) {}

    /**
     * @return LengthAwarePaginator<int, Team>
     */
    public function execute(TeamFilters $filters): LengthAwarePaginator
    {
        return $this->teams->paginate($filters);
    }
}
