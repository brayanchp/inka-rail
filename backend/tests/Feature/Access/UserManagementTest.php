<?php

declare(strict_types=1);

namespace Tests\Feature\Access;

use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithAccess;
use Tests\TestCase;

final class UserManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    #[Test]
    public function a_viewer_cannot_manage_users(): void
    {
        $this->actingAsRole(SystemRole::Viewer);

        $this->getJson('/users')->assertForbidden()->assertJsonPath('error.code', 'forbidden');
        $this->postJson('/users', [])->assertForbidden();
    }

    #[Test]
    public function an_admin_lists_users_with_filters_and_pagination(): void
    {
        // Fixed names: random Faker names could also match the search term.
        $this->actingAsRole(SystemRole::Admin, ['name' => 'Admin Principal', 'email' => 'admin@test.com']);
        $this->userWithRole(SystemRole::Viewer, ['name' => 'Ximena Quispe', 'email' => 'xquispe@test.com']);
        $this->userWithRole(SystemRole::Viewer, ['name' => 'Luis Paz', 'email' => 'lpaz@test.com', 'is_active' => false]);

        $this->getJson('/users?search=quispe')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'xquispe@test.com')
            ->assertJsonPath('data.0.roles', ['viewer'])
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total', 'per_page']]);

        $this->getJson('/users?status=inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Luis Paz');
    }

    #[Test]
    public function an_admin_creates_a_user_with_roles_and_a_hashed_password(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $response = $this->postJson('/users', [
            'name' => 'Nuevo Usuario',
            'email' => 'Nuevo@Test.com',
            'password' => 'secret-123',
            'roles' => ['viewer'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'nuevo@test.com')
            ->assertJsonPath('data.roles', ['viewer'])
            ->assertJsonPath('data.is_active', true)
            ->assertJsonMissingPath('data.password');

        $user = User::query()->findOrFail($response->json('data.id'));
        $this->assertTrue(Hash::check('secret-123', $user->password));
        $this->assertNotSame('secret-123', $user->password);
    }

    #[Test]
    public function creating_a_user_validates_the_input(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        User::factory()->create(['email' => 'taken@test.com']);

        $this->postJson('/users', [
            'name' => '',
            'email' => 'taken@test.com',
            'password' => 'short',
            'roles' => ['does-not-exist'],
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['name', 'email', 'password', 'roles.0']]]);
    }

    #[Test]
    public function an_admin_updates_a_user_without_changing_the_password(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        $user = $this->userWithRole(SystemRole::Viewer, ['password' => 'original-pass']);

        $this->putJson("/users/{$user->id}", [
            'name' => 'Nombre Editado',
            'email' => $user->email,
            'roles' => ['admin'],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nombre Editado')
            ->assertJsonPath('data.roles', ['admin']);

        $this->assertTrue(Hash::check('original-pass', $user->fresh()->password));
    }

    #[Test]
    public function a_missing_user_returns_404(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $this->getJson('/users/9999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'resource_not_found')
            ->assertJsonPath('error.details.resource', 'user');
    }

    #[Test]
    public function a_deactivated_user_loses_access_immediately_and_cannot_log_in(): void
    {
        $user = $this->userWithRole(SystemRole::Viewer, ['password' => 'secret-123']);
        $token = $this->postJson('/login', ['email' => $user->email, 'password' => 'secret-123'])->json('data.access_token');
        $this->app['auth']->forgetGuards();

        $admin = $this->userWithRole(SystemRole::Admin);
        $this->actingAs($admin, 'api')
            ->patchJson("/users/{$user->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/me')->assertUnauthorized();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'secret-123'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'account_inactive');
    }

    #[Test]
    public function an_admin_reactivates_a_user(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        $user = $this->userWithRole(SystemRole::Viewer, ['is_active' => false]);

        $this->patchJson("/users/{$user->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    #[Test]
    public function an_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->actingAsRole(SystemRole::Admin);

        $this->patchJson("/users/{$admin->id}/deactivate")
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'cannot_deactivate_self');
    }

    #[Test]
    public function the_last_active_administrator_cannot_lose_the_admin_role(): void
    {
        $admin = $this->actingAsRole(SystemRole::Admin);

        $this->putJson("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['viewer'],
        ])
            ->assertConflict()
            ->assertJsonPath('error.code', 'last_administrator');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    #[Test]
    public function an_administrator_can_be_demoted_when_another_one_remains(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        $other = $this->userWithRole(SystemRole::Admin);

        $this->putJson("/users/{$other->id}", [
            'name' => $other->name,
            'email' => $other->email,
            'roles' => ['viewer'],
        ])->assertOk()->assertJsonPath('data.roles', ['viewer']);
    }
}
