<?php

declare(strict_types=1);

namespace Tests\Feature\Access;

use App\Modules\Access\Domain\Enums\PermissionName;
use App\Modules\Access\Domain\Enums\SystemRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithAccess;
use Tests\TestCase;

final class RoleManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
    }

    #[Test]
    public function the_seeders_create_the_admin_and_read_only_roles(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $roles = collect($this->getJson('/roles')->assertOk()->json('data'))->keyBy('name');

        $this->assertTrue($roles['admin']['is_system']);
        $this->assertCount(count(PermissionName::cases()), $roles['admin']['permissions']);
        $this->assertEqualsCanonicalizing(
            ['competitions.view', 'players.view', 'teams.view'],
            $roles['viewer']['permissions'],
        );
    }

    #[Test]
    public function an_admin_creates_updates_and_deletes_a_custom_role(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $id = $this->postJson('/roles', [
            'name' => 'Editor',
            'permissions' => ['competitions.view', 'competitions.import'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'editor')
            ->assertJsonPath('data.is_system', false)
            ->json('data.id');

        $this->putJson("/roles/{$id}", ['name' => 'editor', 'permissions' => ['teams.view']])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['teams.view']);

        $this->deleteJson("/roles/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('roles', ['id' => $id]);
    }

    #[Test]
    public function role_input_is_validated(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $this->postJson('/roles', ['name' => 'admin', 'permissions' => ['made.up']])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['name', 'permissions.0']]]);
    }

    #[Test]
    public function system_roles_are_protected(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        $viewer = Role::findByName('viewer', 'api');

        $this->putJson("/roles/{$viewer->id}", ['name' => 'viewer', 'permissions' => []])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'role_protected');

        $this->deleteJson("/roles/{$viewer->id}")
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'role_protected');
    }

    #[Test]
    public function a_role_in_use_cannot_be_deleted(): void
    {
        $this->actingAsRole(SystemRole::Admin);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'api']);
        $this->userWithRole('editor');

        $this->deleteJson("/roles/{$role->id}")
            ->assertConflict()
            ->assertJsonPath('error.code', 'role_in_use');
    }

    #[Test]
    public function the_permission_catalog_is_listed_with_labels(): void
    {
        $this->actingAsRole(SystemRole::Admin);

        $this->getJson('/permissions')
            ->assertOk()
            ->assertJsonCount(count(PermissionName::cases()), 'data')
            ->assertJsonFragment([
                'name' => 'competitions.import',
                'subject' => 'competitions',
                'action' => 'import',
                'label' => 'Importar competiciones',
            ]);
    }

    #[Test]
    public function a_viewer_cannot_see_or_change_roles(): void
    {
        $this->actingAsRole(SystemRole::Viewer);

        $this->getJson('/roles')->assertForbidden();
        $this->getJson('/permissions')->assertForbidden();
        $this->postJson('/roles', ['name' => 'x', 'permissions' => []])->assertForbidden();
    }

    #[Test]
    public function the_profile_exposes_permissions_as_casl_rules(): void
    {
        $this->actingAsRole(SystemRole::Viewer);

        $abilities = $this->getJson('/me')->assertOk()->json('data.abilities');

        $this->assertEqualsCanonicalizing([
            ['action' => 'view', 'subject' => 'competitions'],
            ['action' => 'view', 'subject' => 'players'],
            ['action' => 'view', 'subject' => 'teams'],
        ], $abilities);
    }
}
