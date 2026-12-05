<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Minimal football-data.org v4 payloads, shaped like the real API.
 */
trait FakesFootballData
{
    protected const string API = 'https://api.football-data.org/v4';

    /**
     * @param  bool  $fakeQueue  keeps background jobs (player details sync) from running inline
     */
    protected function configureFootballData(int $requestsPerMinute = 9, bool $fakeQueue = true): void
    {
        config([
            'services.football_data.url' => self::API,
            'services.football_data.token' => 'test-token',
            'services.football_data.requests_per_minute' => $requestsPerMinute,
            'services.football_data.reserved_for_users_per_minute' => 3,
            'services.football_data.sync_ttl_minutes' => 60,
        ]);

        if ($fakeQueue) {
            Queue::fake();
        }
    }

    /**
     * Body of GET /persons/{id}: the only endpoint with the shirt number on the free plan.
     *
     * @return array<string, mixed>
     */
    protected function personPayload(int $id, string $name, string $position, ?int $shirtNumber): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'position' => $position,
            'dateOfBirth' => '2001-09-05',
            'nationality' => 'England',
            'shirtNumber' => $shirtNumber,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function competitionsPayload(): array
    {
        return ['count' => 2, 'competitions' => [
            $this->competitionPayload(2021, 'PL', 'Premier League', 'England'),
            $this->competitionPayload(2014, 'PD', 'Primera Division', 'Spain'),
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    protected function competitionPayload(int $id, string $code, string $name, string $area): array
    {
        return [
            'id' => $id,
            'area' => ['id' => 1, 'name' => $area, 'code' => mb_strtoupper(mb_substr($area, 0, 3)), 'flag' => "https://crests.football-data.org/{$id}.svg"],
            'name' => $name,
            'code' => $code,
            'type' => 'LEAGUE',
            'emblem' => "https://crests.football-data.org/{$code}.png",
            'plan' => 'TIER_ONE',
            'currentSeason' => ['id' => 1, 'startDate' => '2026-08-15', 'endDate' => '2027-05-23'],
        ];
    }

    /**
     * Body of GET /competitions/PL/teams with two teams.
     *
     * @param  list<array<string, mixed>>|null  $arsenalSquad
     * @return array<string, mixed>
     */
    protected function competitionTeamsPayload(?array $arsenalSquad = null): array
    {
        return [
            'count' => 2,
            'competition' => ['id' => 2021, 'name' => 'Premier League', 'code' => 'PL', 'type' => 'LEAGUE', 'emblem' => 'https://crests.football-data.org/PL.png'],
            'season' => ['id' => 1, 'startDate' => '2026-08-15', 'endDate' => '2027-05-23'],
            'teams' => [
                $this->teamPayload(57, 'Arsenal FC', 'ARS', $arsenalSquad ?? [
                    $this->playerPayload(1001, 'David Raya', 'Goalkeeper', 22),
                    $this->playerPayload(1002, 'Bukayo Saka', 'Right Winger', 7),
                ]),
                $this->teamPayload(65, 'Manchester City FC', 'MCI', [
                    $this->playerPayload(2001, 'Erling Haaland', 'Centre-Forward', 9),
                ]),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $squad
     * @return array<string, mixed>
     */
    protected function teamPayload(int $id, string $name, string $tla, array $squad): array
    {
        return [
            'area' => ['id' => 2072, 'name' => 'England', 'code' => 'ENG'],
            'id' => $id,
            'name' => $name,
            'shortName' => explode(' ', $name)[0],
            'tla' => $tla,
            'crest' => "https://crests.football-data.org/{$id}.png",
            'address' => 'Somewhere 1, London',
            'website' => 'https://example.com',
            'founded' => 1886,
            'clubColors' => 'Red / White',
            'venue' => 'Stadium',
            'squad' => $squad,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function playerPayload(int $id, string $name, string $position, ?int $shirtNumber): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'position' => $position,
            'dateOfBirth' => '2001-09-05',
            'nationality' => 'England',
            'shirtNumber' => $shirtNumber,
        ];
    }

    protected function fakeFootballDataApi(int $requestsAvailable = 8): void
    {
        $headers = ['X-RequestsAvailable' => (string) $requestsAvailable, 'X-RequestCounter-Reset' => '42'];

        Http::fake([
            self::API.'/competitions' => Http::response($this->competitionsPayload(), 200, $headers),
            self::API.'/competitions/PL/teams' => Http::response($this->competitionTeamsPayload(), 200, $headers),
            self::API.'/competitions/2021/teams' => Http::response($this->competitionTeamsPayload(), 200, $headers),
            self::API.'/competitions/XX/teams' => Http::response(['message' => 'Not found', 'errorCode' => 404], 404, $headers),
            self::API.'/competitions/CLI/teams' => Http::response(['message' => 'Restricted', 'errorCode' => 403], 403, $headers),
        ]);
    }
}
