<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Contracts;

use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\DTOs\PlayerFilters;
use App\Modules\Football\Infrastructure\Models\Player;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlayerRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, Player>
     */
    public function paginate(PlayerFilters $filters): LengthAwarePaginator;

    /**
     * Ids of players in a squad whose details (shirt number) were never fetched.
     *
     * @return list<int>
     */
    public function idsPendingDetails(int $limit): array;

    public function countPendingDetails(): int;

    /**
     * Stores the details fetched for a player; null fields keep their current value.
     * A null $details just marks the player as done (e.g. the provider no longer knows them).
     */
    public function saveDetails(int $playerId, ?PlayerData $details, DateTimeInterface $syncedAt): void;
}
