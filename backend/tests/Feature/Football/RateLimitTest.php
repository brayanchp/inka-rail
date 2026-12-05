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

/**
 * The API must keep answering when the football-data.org quota is used up.
 */
final class RateLimitTest extends TestCase
{
    use FakesFootballData, InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->actingAsRole(SystemRole::Admin);
    }

    #[Test]
    public function our_own_counter_stops_before_the_provider_quota_and_answers_429(): void
    {
        $this->configureFootballData(requestsPerMinute: 1);
        $this->fakeFootballDataApi();

        $this->getJson('/competitions/PL')->assertOk();

        $this->getJson('/competitions')
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'external_rate_limit_exceeded')
            ->assertHeader('Retry-After');

        Http::assertSentCount(1);
    }

    #[Test]
    public function stored_data_keeps_working_while_the_quota_is_exhausted(): void
    {
        $this->configureFootballData(requestsPerMinute: 1);
        $this->fakeFootballDataApi();
        $this->getJson('/competitions/PL')->assertOk();

        $this->getJson('/competitions')->assertTooManyRequests();

        $this->getJson('/competitions/PL')->assertOk()->assertJsonPath('meta.source', 'database');
        $this->getJson('/team')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/players')->assertOk()->assertJsonCount(3, 'data');
    }

    #[Test]
    public function when_the_provider_says_no_requests_are_left_we_stop_calling_it(): void
    {
        $this->configureFootballData();
        $this->fakeFootballDataApi(requestsAvailable: 0);

        $this->getJson('/competitions')->assertOk();

        $this->getJson('/competitions/PL')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', '42');

        Http::assertSentCount(1);
    }

    #[Test]
    public function a_429_from_the_provider_blocks_further_calls_until_its_reset(): void
    {
        $this->configureFootballData();
        Http::fake([self::API.'/*' => Http::response(['message' => 'Too many requests'], 429, ['X-RequestCounter-Reset' => '30'])]);

        $this->getJson('/competitions')->assertTooManyRequests()->assertHeader('Retry-After', '30');
        $this->getJson('/competitions/PL')->assertTooManyRequests();

        Http::assertSentCount(1);
    }

    #[Test]
    public function the_quota_is_available_again_after_a_minute(): void
    {
        $this->configureFootballData(requestsPerMinute: 1);
        $this->fakeFootballDataApi();
        $this->getJson('/competitions/PL')->assertOk();
        $this->getJson('/competitions')->assertTooManyRequests();

        $this->travel(61)->seconds();

        $this->getJson('/competitions')->assertOk()->assertJsonPath('meta.source', 'football-data');
    }
}
