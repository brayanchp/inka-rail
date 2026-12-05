<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Repositories;

use App\Modules\Football\Domain\Contracts\TeamRepositoryInterface;
use App\Modules\Football\Domain\DTOs\TeamFilters;
use App\Modules\Football\Infrastructure\Models\Team;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentTeamRepository implements TeamRepositoryInterface
{
    public function paginate(TeamFilters $filters): LengthAwarePaginator
    {
        return Team::query()
            ->with('competitions:id,code,name,emblem')
            ->withCount('players')
            ->when($filters->search, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('short_name', "%{$search}%")
                    ->orWhereLike('tla', "%{$search}%"),
            ))
            ->when($filters->competitionId, fn (Builder $query, int $competitionId) => $query->whereHas(
                'competitions',
                fn (Builder $query) => $query->whereKey($competitionId),
            ))
            ->orderBy('name')
            ->paginate($filters->perPage);
    }

    public function getById(int $id): Team
    {
        return Team::query()
            ->with(['players', 'competitions:id,code,name,emblem'])
            ->withCount('players')
            ->find($id)
            ?? throw new ResourceNotFoundException('team', $id);
    }
}
