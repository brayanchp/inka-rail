<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Controllers;

use App\Modules\Football\Application\UseCases\GetTeamUseCase;
use App\Modules\Football\Application\UseCases\ListTeamsUseCase;
use App\Modules\Football\Presentation\Http\Requests\ListTeamsRequest;
use App\Modules\Football\Presentation\Http\Resources\TeamResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class TeamController
{
    public function index(ListTeamsRequest $request, ListTeamsUseCase $listTeams): AnonymousResourceCollection
    {
        return TeamResource::collection($listTeams->execute($request->toFilters()));
    }

    public function show(int $team, GetTeamUseCase $getTeam): TeamResource
    {
        return new TeamResource($getTeam->execute($team));
    }
}
