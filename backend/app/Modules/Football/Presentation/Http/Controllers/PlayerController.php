<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Controllers;

use App\Modules\Football\Application\UseCases\ListPlayersUseCase;
use App\Modules\Football\Presentation\Http\Requests\ListPlayersRequest;
use App\Modules\Football\Presentation\Http\Resources\PlayerResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PlayerController
{
    public function index(ListPlayersRequest $request, ListPlayersUseCase $listPlayers): AnonymousResourceCollection
    {
        return PlayerResource::collection($listPlayers->execute($request->toFilters()));
    }
}
