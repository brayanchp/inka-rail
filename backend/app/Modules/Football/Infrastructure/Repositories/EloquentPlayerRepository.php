<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Repositories;

use App\Modules\Football\Domain\Contracts\PlayerRepositoryInterface;
use App\Modules\Football\Domain\DTOs\PlayerFilters;
use App\Modules\Football\Infrastructure\Models\Player;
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
}
