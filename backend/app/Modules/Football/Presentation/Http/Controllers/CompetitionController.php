<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Controllers;

use App\Modules\Football\Application\UseCases\ImportCompetitionUseCase;
use App\Modules\Football\Application\UseCases\ListCompetitionsUseCase;
use App\Modules\Football\Presentation\Http\Resources\CompetitionResource;
use App\Modules\Football\Presentation\Http\Resources\FreshnessMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CompetitionController
{
    public function index(ListCompetitionsUseCase $listCompetitions): AnonymousResourceCollection
    {
        $result = $listCompetitions->execute();

        return CompetitionResource::collection($result->competitions)
            ->additional(FreshnessMeta::from($result->freshness));
    }

    public function show(string $competition, ImportCompetitionUseCase $importCompetition): JsonResponse
    {
        $result = $importCompetition->execute($competition);

        // Always 200: a GET that imports data is still a read (JsonResource would send 201 for new models).
        return (new CompetitionResource($result->competition))
            ->additional(FreshnessMeta::from($result->freshness))
            ->response()
            ->setStatusCode(200);
    }
}
