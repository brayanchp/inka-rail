<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Repositories;

use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\DTOs\PlayerFilters;
use App\Modules\Football\Infrastructure\Models\Player;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentPlayerRepository implements PlayerRepositoryInterface
{
    public function paginate(PlayerFilters $filters): LengthAwarePaginator
    {
        return Player::query()
            ->with('team:id,name,short_name,tla,crest')
            ->when($filters->search, fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->when($filters->teamId, fn (Builder $query, int $teamId) => $query->where('team_id', $teamId))
            ->when($filters->position, fn (Builder $query, string $position) => $query->whereLike('position', $position))
            ->orderBy('name')
            ->paginate($filters->perPage);
    }

    public function idsPendingDetails(int $limit): array
    {
        return $this->pendingDetails()->orderBy('id')->limit($limit)->pluck('id')->all();
    }

    public function countPendingDetails(): int
    {
        return $this->pendingDetails()->count();
    }

    public function saveDetails(int $playerId, ?PlayerData $details, DateTimeInterface $syncedAt): void
    {
        $attributes = ['details_synced_at' => $syncedAt];

        if ($details !== null) {
            $attributes += array_filter([
                'shirt_number' => $details->shirtNumber,
                'position' => $details->position,
                'date_of_birth' => $details->dateOfBirth,
                'nationality' => $details->nationality,
            ], fn (mixed $value) => $value !== null);
        }

        Player::query()->whereKey($playerId)->update($attributes);
    }

    /**
     * @return Builder<Player>
     */
    private function pendingDetails(): Builder
    {
        return Player::query()->whereNull('details_synced_at')->whereNotNull('team_id');
    }
}
