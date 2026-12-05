<?php

declare(strict_types=1);

namespace Tests\Feature\Football;

use App\Modules\Access\Domain\Enums\SystemRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesFootballData;
use Tests\Concerns\InteractsWithAccess;
use Tests\TestCase;

final class TeamAndPlayerEndpointsTest extends TestCase
{
    use FakesFootballData, InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->configureFootballData();
        $this->fakeFootballDataApi();

        $this->actingAsRole(SystemRole::Admin);
        $this->getJson('/competitions/PL')->assertOk();

        // From here on only stored data is used.
        Http::fake(fn () => throw new \RuntimeException('The provider must not be called'));
        $this->actingAsRole(SystemRole::Viewer);
    }

    #[Test]
    public function teams_are_listed_with_filters(): void
    {
        $this->getJson('/team')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Arsenal FC')
            ->assertJsonPath('data.0.players_count', 2)
            ->assertJsonPath('data.0.competitions.0.code', 'PL')
            ->assertJsonStructure(['meta' => ['total', 'current_page']]);

        $this->getJson('/team?search=city')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/team?competition=2021')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/team?competition=9999')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_team_shows_its_players(): void
    {
        $this->getJson('/team/57')
            ->assertOk()
            ->assertJsonPath('data.name', 'Arsenal FC')
            ->assertJsonCount(2, 'data.players')
            ->assertJsonFragment(['name' => 'Bukayo Saka', 'position' => 'Right Winger', 'shirt_number' => 7]);
    }

    #[Test]
    public function an_unknown_team_is_a_404(): void
    {
        $this->getJson('/team/999999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'resource_not_found')
            ->assertJsonPath('error.details.resource', 'team');
    }

    #[Test]
    public function players_are_listed_with_their_team_and_filters(): void
    {
        $this->getJson('/players')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Bukayo Saka')
            ->assertJsonPath('data.0.team.tla', 'ARS');

        $this->getJson('/players?team=65')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/players?position=goalkeeper')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/players?search=haal')->assertOk()->assertJsonPath('data.0.shirt_number', 9);
    }

    #[Test]
    public function invalid_filters_are_a_422(): void
    {
        $this->getJson('/players?per_page=500')->assertUnprocessable();
        $this->getJson('/team?competition=abc')->assertUnprocessable();
    }
}
