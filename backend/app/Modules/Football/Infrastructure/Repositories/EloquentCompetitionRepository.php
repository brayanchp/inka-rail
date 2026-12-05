<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Repositories;

use App\Modules\Football\Domain\Contracts\CompetitionRepositoryInterface;
use App\Modules\Football\Domain\DTOs\CompetitionData;
use App\Modules\Football\Domain\DTOs\CompetitionImport;
use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\DTOs\TeamData;
use App\Modules\Football\Infrastructure\Models\Competition;
use App\Modules\Football\Infrastructure\Models\Player;
use App\Modules\Football\Infrastructure\Models\Team;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentCompetitionRepository implements CompetitionRepositoryInterface
{
    private const array TEAM_COLUMNS = [
        'name', 'short_name', 'tla', 'crest', 'address', 'website', 'founded', 'club_colors', 'venue', 'area_name',
    ];

    private const array PLAYER_COLUMNS = ['team_id', 'name', 'date_of_birth', 'nationality'];

    public function listed(): Collection
    {
        return Competition::query()
            ->whereNotNull('listed_at')
            ->withCount('teams')
            ->orderBy('area_name')
            ->orderBy('name')
            ->get();
    }

    public function lastListedAt(): ?DateTimeInterface
    {
        $last = Competition::query()->max('listed_at');

        return $last === null ? null : CarbonImmutable::parse($last);
    }

    public function saveListed(array $competitions, DateTimeInterface $syncedAt): void
    {
        DB::transaction(function () use ($competitions, $syncedAt): void {
            foreach ($competitions as $competition) {
                Competition::query()->updateOrCreate(
                    ['id' => $competition->id],
                    $this->competitionAttributes($competition) + ['listed_at' => $syncedAt],
                );
            }
        });
    }

    public function findByIdOrCode(string $identifier): ?Competition
    {
        return ctype_digit($identifier)
            ? Competition::query()->find((int) $identifier)
            : Competition::query()->where('code', mb_strtoupper($identifier))->first();
    }

    public function saveImport(CompetitionImport $import, DateTimeInterface $syncedAt): Competition
    {
        return DB::transaction(function () use ($import, $syncedAt): Competition {
            $competition = Competition::query()->updateOrCreate(
                ['id' => $import->competition->id],
                $this->competitionAttributes($import->competition) + ['teams_synced_at' => $syncedAt],
            );

            $teams = $this->uniqueById($import->teams);
            Team::query()->upsert(array_map($this->teamRow(...), $teams), ['id'], self::TEAM_COLUMNS);
            $competition->teams()->sync(array_keys($teams));

            $players = [];
            foreach ($teams as $team) {
                foreach ($team->squad as $player) {
                    $players[$player->id] = $this->playerRow($player, $team->id);
                }
            }

            foreach (array_chunk($players, 500) as $chunk) {
                Player::query()->upsert($chunk, ['id'], $this->playerUpdateColumns());
            }

            // Players no longer in these squads left the club: keep them, without a team.
            Player::query()
                ->whereIn('team_id', array_keys($teams))
                ->whereNotIn('id', array_keys($players) ?: [0])
                ->update(['team_id' => null]);

            return $competition;
        });
    }

    public function withTeams(Competition $competition): Competition
    {
        return $competition->load([
            'teams' => fn (BelongsToMany $query) => $query->withCount('players')->orderBy('name'),
        ]);
    }

    /**
     * Columns refreshed when a player already exists. The squad endpoint has no shirt number
     * and only a coarse position, so a re-import must not erase the details synced later.
     *
     * @return array<int|string, mixed>
     */
    private function playerUpdateColumns(): array
    {
        return [
            ...self::PLAYER_COLUMNS,
            'shirt_number' => DB::raw('COALESCE(excluded.shirt_number, players.shirt_number)'),
            'position' => DB::raw('COALESCE(players.position, excluded.position)'),
        ];
    }

    /**
     * Only the fields the provider sent, so partial payloads never erase stored data.
     *
     * @return array<string, mixed>
     */
    private function competitionAttributes(CompetitionData $data): array
    {
        return array_filter([
            'name' => $data->name,
            'code' => $data->code,
            'type' => $data->type,
            'emblem' => $data->emblem,
            'plan' => $data->plan,
            'area_name' => $data->areaName,
            'area_code' => $data->areaCode,
            'area_flag' => $data->areaFlag,
            'season_start' => $data->seasonStart,
            'season_end' => $data->seasonEnd,
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private function teamRow(TeamData $team): array
    {
        return [
            'id' => $team->id,
            'name' => $team->name,
            'short_name' => $team->shortName,
            'tla' => $team->tla,
            'crest' => $team->crest,
            'address' => $team->address,
            'website' => $team->website,
            'founded' => $team->founded,
            'club_colors' => $team->clubColors,
            'venue' => $team->venue,
            'area_name' => $team->areaName,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function playerRow(PlayerData $player, int $teamId): array
    {
        return [
            'id' => $player->id,
            'team_id' => $teamId,
            'name' => $player->name,
            'position' => $player->position,
            'shirt_number' => $player->shirtNumber,
            'date_of_birth' => $player->dateOfBirth,
            'nationality' => $player->nationality,
        ];
    }

    /**
     * An upsert cannot touch the same row twice, so repeated ids are collapsed (last wins).
     *
     * @param  list<TeamData>  $teams
     * @return array<int, TeamData>
     */
    private function uniqueById(array $teams): array
    {
        $unique = [];
        foreach ($teams as $team) {
            $unique[$team->id] = $team;
        }

        return $unique;
    }
}
