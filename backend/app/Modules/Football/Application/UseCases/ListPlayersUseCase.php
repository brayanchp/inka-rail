<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\UseCases;

use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Domain\DTOs\PlayerFilters;
use App\Modules\Football\Infrastructure\Models\Player;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * GET /players. Only stored data: works even when football-data.org is down.
 */
final readonly class ListPlayersUseCase
{
    public function __construct(private PlayerRepositoryInterface $players) {}

    /**
     * @return LengthAwarePaginator<int, Player>
     */
    public function execute(PlayerFilters $filters): LengthAwarePaginator
    {
        return $this->players->paginate($filters);
    }
}
