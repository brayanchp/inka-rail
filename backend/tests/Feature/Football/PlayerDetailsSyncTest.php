<?php

declare(strict_types=1);

namespace Tests\Feature\Football;

use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Football\Application\UseCases\SyncPlayerDetailsUseCase;
use App\Modules\Football\Domain\Events\CompetitionImported;
use App\Modules\Football\Infrastructure\Jobs\SyncPlayerDetailsJob;
use App\Modules\Football\Infrastructure\Listeners\QueuePlayerDetailsSync;
use App\Modules\Football\Infrastructure\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesFootballData;
use Tests\Concerns\InteractsWithAccess;
use Tests\TestCase;

/**
 * The free plan has no shirt numbers in squads: they are fetched per player in the background.
 */
final class PlayerDetailsSyncTest extends TestCase
{
    use FakesFootballData, InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->actingAsRole(SystemRole::Admin);
    }

    #[Test]
    public function importing_a_competition_emits_an_event_that_queues_the_sync(): void
    {
        $this->configureFootballData();
        Event::fake([CompetitionImported::class]);
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/PL')->assertOk();

        Event::assertDispatched(CompetitionImported::class, fn (CompetitionImported $e) => $e->competitionId === 2021 && $e->teamsCount === 2);
        Event::assertListening(CompetitionImported::class, QueuePlayerDetailsSync::class);
    }

    #[Test]
    public function the_listener_queues_the_background_job(): void
    {
        $this->configureFootballData();
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/PL')->assertOk();

        Queue::assertPushed(SyncPlayerDetailsJob::class);
    }

    #[Test]
    public function the_sync_stores_shirt_numbers_and_a_reimport_keeps_them(): void
    {
        $this->configureFootballData(requestsPerMinute: 20);
        $this->importPremierLeagueWithoutShirtNumbers();

        Http::fake([
            self::API.'/persons/1001' => Http::response($this->personPayload(1001, 'David Raya', 'Goalkeeper', 22)),
            self::API.'/persons/1002' => Http::response($this->personPayload(1002, 'Bukayo Saka', 'Right Winger', 7)),
            self::API.'/persons/2001' => Http::response([], 404),
        ]);

        $result = app(SyncPlayerDetailsUseCase::class)->execute(batchSize: 10);

        $this->assertSame(3, $result->synced);
        $this->assertTrue($result->isFinished());
        $this->assertSame(7, Player::query()->find(1002)->shirt_number);
        $this->assertSame('Right Winger', Player::query()->find(1002)->position);
        $this->assertNotNull(Player::query()->find(2001)->details_synced_at);

        // A later re-import (squad without shirt numbers) must not erase them.
        $this->travel(2)->hours();
        Http::fake([self::API.'/competitions/PL/teams' => Http::response($this->competitionTeamsPayload(arsenalSquad: [
            $this->playerPayload(1001, 'David Raya', 'Goalkeeper', null),
            $this->playerPayload(1002, 'Bukayo Saka', 'Offence', null),
        ]))]);
        $this->getJson('/competitions/PL')->assertOk()->assertJsonPath('meta.source', 'football-data');

        $this->assertSame(7, Player::query()->find(1002)->shirt_number);
        $this->assertSame('Right Winger', Player::query()->find(1002)->position);
    }

    #[Test]
    public function background_work_leaves_quota_for_users(): void
    {
        // 5 per minute, 3 reserved for users => the background job may use only 2.
        $this->configureFootballData(requestsPerMinute: 5);
        $this->importPremierLeagueWithoutShirtNumbers(); // uses 1

        Http::fake([self::API.'/persons/*' => Http::response($this->personPayload(1, 'X', 'Defence', 4))]);

        $result = app(SyncPlayerDetailsUseCase::class)->execute(batchSize: 10);

        $this->assertSame(1, $result->synced);
        $this->assertSame(2, $result->remaining);
        $this->assertNotNull($result->retryAfterSeconds);

        // Users still get their reserved requests.
        Http::fake([self::API.'/competitions' => Http::response($this->competitionsPayload())]);
        $this->getJson('/competitions')->assertOk()->assertJsonPath('meta.source', 'football-data');
    }

    #[Test]
    public function players_expose_whether_their_details_are_still_pending(): void
    {
        $this->configureFootballData();
        $this->importPremierLeagueWithoutShirtNumbers();

        $this->getJson('/players?search=saka')
            ->assertOk()
            ->assertJsonPath('data.0.shirt_number', null)
            ->assertJsonPath('data.0.details_pending', true);
    }

    private function importPremierLeagueWithoutShirtNumbers(): void
    {
        Http::fake([self::API.'/competitions/PL/teams' => Http::response($this->competitionTeamsPayload(arsenalSquad: [
            $this->playerPayload(1001, 'David Raya', 'Goalkeeper', null),
            $this->playerPayload(1002, 'Bukayo Saka', 'Offence', null),
        ]))]);

        $this->getJson('/competitions/PL')->assertOk();
    }
}
