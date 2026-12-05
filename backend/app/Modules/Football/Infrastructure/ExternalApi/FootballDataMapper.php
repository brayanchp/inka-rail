<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\ExternalApi;

use App\Modules\Football\Domain\DTOs\CompetitionData;
use App\Modules\Football\Domain\DTOs\CompetitionImport;
use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\DTOs\TeamData;

/**
 * Translates football-data.org v4 JSON into domain DTOs. The only place that knows its field names.
 */
final class FootballDataMapper
{
    /**
     * @param  array<string, mixed>  $competition
     * @param  array<string, mixed>|null  $season  overrides currentSeason (the /teams endpoint sends it apart)
     */
    public function competition(array $competition, ?array $season = null): CompetitionData
    {
        $area = $competition['area'] ?? [];
        $season ??= $competition['currentSeason'] ?? [];

        return new CompetitionData(
            id: (int) $competition['id'],
            name: (string) $competition['name'],
            code: $competition['code'] ?? null,
            type: $competition['type'] ?? null,
            emblem: $competition['emblem'] ?? null,
            plan: $competition['plan'] ?? null,
            areaName: $area['name'] ?? null,
            areaCode: $area['code'] ?? null,
            areaFlag: $area['flag'] ?? null,
            seasonStart: $season['startDate'] ?? null,
            seasonEnd: $season['endDate'] ?? null,
        );
    }

    /**
     * Body of GET /competitions/{id}/teams.
     *
     * @param  array<string, mixed>  $body
     */
    public function competitionImport(array $body): CompetitionImport
    {
        return new CompetitionImport(
            competition: $this->competition($body['competition'], $body['season'] ?? null),
            teams: array_map($this->team(...), $body['teams'] ?? []),
        );
    }

    /**
     * @param  array<string, mixed>  $team
     */
    public function team(array $team): TeamData
    {
        return new TeamData(
            id: (int) $team['id'],
            name: (string) $team['name'],
            shortName: $team['shortName'] ?? null,
            tla: $team['tla'] ?? null,
            crest: $team['crest'] ?? null,
            address: $team['address'] ?? null,
            website: $team['website'] ?? null,
            founded: isset($team['founded']) ? (int) $team['founded'] : null,
            clubColors: $team['clubColors'] ?? null,
            venue: $team['venue'] ?? null,
            areaName: $team['area']['name'] ?? null,
            squad: array_map($this->player(...), $team['squad'] ?? []),
        );
    }

    /**
     * @param  array<string, mixed>  $player
     */
    public function player(array $player): PlayerData
    {
        $name = $player['name'] ?? trim(($player['firstName'] ?? '').' '.($player['lastName'] ?? ''));

        return new PlayerData(
            id: (int) $player['id'],
            name: (string) $name,
            position: $player['position'] ?? null,
            shirtNumber: isset($player['shirtNumber']) ? (int) $player['shirtNumber'] : null,
            dateOfBirth: $player['dateOfBirth'] ?? null,
            nationality: $player['nationality'] ?? null,
        );
    }
}
