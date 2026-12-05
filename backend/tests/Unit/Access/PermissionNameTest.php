<?php

declare(strict_types=1);

namespace Tests\Unit\Access;

use App\Modules\Access\Domain\Enums\PermissionName;
use App\Modules\Access\Domain\Enums\SystemRole;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PermissionNameTest extends TestCase
{
    #[Test]
    public function permissions_map_to_casl_rules(): void
    {
        $this->assertSame(
            ['action' => 'import', 'subject' => 'competitions'],
            PermissionName::CompetitionsImport->toAbilityRule(),
        );
        $this->assertSame(
            ['action' => 'change-status', 'subject' => 'users'],
            PermissionName::UsersChangeStatus->toAbilityRule(),
        );
    }

    #[Test]
    public function every_permission_follows_the_subject_dot_action_convention(): void
    {
        foreach (PermissionName::cases() as $permission) {
            $this->assertMatchesRegularExpression('/^[a-z]+\.[a-z-]+$/', $permission->value);
            $this->assertNotSame('', $permission->label());
        }
    }

    #[Test]
    public function the_admin_role_gets_everything_and_the_viewer_only_read_access(): void
    {
        $this->assertSame(PermissionName::cases(), SystemRole::Admin->permissions());

        foreach (SystemRole::Viewer->permissions() as $permission) {
            $this->assertSame('view', $permission->action());
        }
    }

    #[Test]
    public function system_roles_are_recognized_by_name(): void
    {
        $this->assertTrue(SystemRole::isSystem('admin'));
        $this->assertTrue(SystemRole::isSystem('viewer'));
        $this->assertFalse(SystemRole::isSystem('editor'));
    }
}
