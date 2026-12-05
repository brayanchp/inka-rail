<?php

declare(strict_types=1);

namespace Tests\Feature\Football;

use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Football\Infrastructure\Models\Competition;
use App\Modules\Football\Infrastructure\Models\Player;
use App\Modules\Football\Infrastructure\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesFootballData;
use Tests\Concerns\InteractsWithAccess;
use Tests\TestCase;

final class CompetitionEndpointsTest extends TestCase
{
    use FakesFootballData, InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->configureFootballData();
        $this->actingAsRole(SystemRole::Admin);
    }

    #[Test]
    public function competitions_are_fetched_once_and_then_served_from_the_database(): void
    {
        $this->fakeFootballDataApi();

        $this->getJson('/competitions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.source', 'football-data')
            ->assertJsonPath('meta.stale', false)
            ->assertJsonFragment(['code' => 'PL', 'name' => 'Premier League']);

        $this->getJson('/competitions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.source', 'database');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('X-Auth-Token', 'test-token'));
    }

    #[Test]
    public function stored_competitions_are_served_when_the_provider_is_down(): void
    {
        $this->fakeFootballDataApi();
        $this->getJson('/competitions')->assertOk();

        $this->travel(2)->hours();
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->getJson('/competitions')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.source', 'database')
            ->assertJsonPath('meta.stale', true)
            ->assertJsonPath('meta.warning', 'external_service_unavailable');
    }

    #[Test]
    public function without_stored_data_a_provider_outage_is_a_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->getJson('/competitions')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'external_service_unavailable');
    }

    #[Test]
    public function querying_a_competition_imports_its_teams_and_players(): void
    {
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/PL')
            ->assertOk()
            ->assertJsonPath('data.code', 'PL')
            ->assertJsonPath('meta.source', 'football-data')
            ->assertJsonCount(2, 'data.teams')
            ->assertJsonPath('data.teams.0.name', 'Arsenal FC')
            ->assertJsonPath('data.teams.0.players_count', 2);

        $this->assertDatabaseHas('players', [
            'id' => 1002, 'name' => 'Bukayo Saka', 'position' => 'Right Winger', 'shirt_number' => 7, 'team_id' => 57,
        ]);
        $this->assertNotNull(Competition::query()->find(2021)->teams_synced_at);
    }

    #[Test]
    public function importing_the_same_competition_twice_does_not_duplicate_records(): void
    {
        Http::fake([self::API.'/competitions/PL/teams' => Http::sequence()
            ->push($this->competitionTeamsPayload())
            ->push($this->competitionTeamsPayload(arsenalSquad: [
                $this->playerPayload(1002, 'Bukayo Saka', 'Right Winger', 7),
            ])),
        ]);

        $this->getJson('/competitions/PL')->assertOk();
        $this->travel(2)->hours();
        $this->getJson('/competitions/PL')->assertOk()->assertJsonPath('meta.source', 'football-data');

        $this->assertSame(1, Competition::query()->count());
        $this->assertSame(2, Team::query()->count());
        $this->assertSame(3, Player::query()->count());
        // Raya left the squad in the second import: kept, but without a club.
        $this->assertNull(Player::query()->find(1001)->team_id);
    }

    #[Test]
    public function a_recent_import_is_served_from_the_database_by_id_or_code(): void
    {
        $this->fakeFootballDataApi();
        $this->getJson('/competitions/PL')->assertOk();

        $this->getJson('/competitions/2021')
            ->assertOk()
            ->assertJsonPath('meta.source', 'database')
            ->assertJsonCount(2, 'data.teams');

        Http::assertSentCount(1);
    }

    #[Test]
    public function an_unknown_competition_is_a_404(): void
    {
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/XX')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'resource_not_found')
            ->assertJsonPath('error.details.resource', 'competition');
    }

    #[Test]
    public function a_competition_outside_the_api_plan_is_reported_clearly(): void
    {
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/CLI')
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'competition_not_available');
    }

    #[Test]
    public function a_viewer_can_list_competitions_but_not_import_them(): void
    {
        $this->fakeFootballDataApi();
        $this->actingAsRole(SystemRole::Viewer);

        $this->getJson('/competitions')->assertOk();
        $this->getJson('/competitions/PL')->assertForbidden();
    }
}
