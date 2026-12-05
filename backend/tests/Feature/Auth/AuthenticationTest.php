<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'secret-password';

    #[Test]
    public function a_user_can_log_in_and_receives_a_bearer_token(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonStructure(['data' => [
                'access_token', 'token_type', 'expires_at',
                'user' => ['id', 'name', 'email', 'is_active', 'roles', 'permissions'],
            ]])
            ->assertJsonMissingPath('data.user.password');
    }

    #[Test]
    public function the_email_is_case_insensitive(): void
    {
        $user = User::factory()->create(['email' => 'ana@test.com', 'password' => self::PASSWORD]);

        $this->postJson('/login', ['email' => 'ANA@Test.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }

    #[Test]
    public function wrong_credentials_return_401(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_credentials');
    }

    #[Test]
    public function a_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD, 'is_active' => false]);

        $this->postJson('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'account_inactive');
    }

    #[Test]
    public function invalid_input_returns_422_with_field_errors(): void
    {
        $this->postJson('/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    }

    #[Test]
    public function login_attempts_are_throttled(): void
    {
        config(['auth.login_attempts_per_minute' => 2]);
        $payload = ['email' => 'ana@test.com', 'password' => 'wrong'];

        $this->postJson('/login', $payload)->assertUnauthorized();
        $this->postJson('/login', $payload)->assertUnauthorized();

        $this->postJson('/login', $payload)
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }

    #[Test]
    public function protected_routes_require_a_token(): void
    {
        $this->getJson('/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        $this->postJson('/logout')->assertUnauthorized();
    }

    #[Test]
    public function unauthenticated_requests_get_json_401_instead_of_a_redirect(): void
    {
        $this->get('/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    #[Test]
    public function the_token_gives_access_to_the_profile(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->loginAndGetToken($user);

        $this->withToken($token)->getJson('/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    #[Test]
    public function logout_revokes_the_token(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->loginAndGetToken($user);

        $this->withToken($token)->postJson('/logout')->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/me')->assertUnauthorized();
    }

    private function loginAndGetToken(User $user): string
    {
        $token = $this->postJson('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->json('data.access_token');

        $this->app['auth']->forgetGuards();

        return $token;
    }
}
