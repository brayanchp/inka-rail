<?php

declare(strict_types=1);

namespace Tests\Unit\Football;

use App\Modules\Football\Application\Services\SyncPolicy;
use App\Modules\Football\Infrastructure\ExternalApi\FootballDataMapper;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Concerns\FakesFootballData;

final class FootballDataMapperTest extends TestCase
{
    use FakesFootballData;

    #[Test]
    public function it_maps_a_competition_with_its_area_and_season(): void
    {
        $competition = (new FootballDataMapper)->competition($this->competitionPayload(2021, 'PL', 'Premier League', 'England'));

        $this->assertSame(2021, $competition->id);
        $this->assertSame('PL', $competition->code);
        $this->assertSame('England', $competition->areaName);
        $this->assertSame('2026-08-15', $competition->seasonStart);
    }

    #[Test]
    public function it_maps_teams_and_squads_including_the_shirt_number(): void
    {
        $import = (new FootballDataMapper)->competitionImport($this->competitionTeamsPayload());

        $this->assertSame('PL', $import->competition->code);
        $this->assertSame('2027-05-23', $import->competition->seasonEnd);
        $this->assertCount(2, $import->teams);
        $this->assertSame('Bukayo Saka', $import->teams[0]->squad[1]->name);
        $this->assertSame(7, $import->teams[0]->squad[1]->shirtNumber);
    }

    #[Test]
    public function it_tolerates_missing_optional_fields(): void
    {
        $player = (new FootballDataMapper)->player(['id' => 5, 'firstName' => 'Ana', 'lastName' => 'Paz']);

        $this->assertSame('Ana Paz', $player->name);
        $this->assertNull($player->shirtNumber);
        $this->assertNull($player->position);
    }

    #[Test]
    public function the_sync_policy_only_trusts_data_younger_than_the_ttl(): void
    {
        $policy = new SyncPolicy(ttlMinutes: 60);

        $this->assertFalse($policy->isFresh(null));
        $this->assertTrue($policy->isFresh(CarbonImmutable::now()->subMinutes(30)));
        $this->assertFalse($policy->isFresh(CarbonImmutable::now()->subMinutes(61)));
    }
}
