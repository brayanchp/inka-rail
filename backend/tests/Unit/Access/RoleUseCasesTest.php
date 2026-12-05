<?php

declare(strict_types=1);

namespace Tests\Unit\Access;

use App\Modules\Access\Application\UseCases\Roles\DeleteRoleUseCase;
use App\Modules\Access\Application\UseCases\Roles\UpdateRoleUseCase;
use App\Modules\Access\Domain\Contracts\RoleRepositoryInterface;
use App\Modules\Access\Domain\DTOs\RoleData;
use App\Modules\Access\Domain\Exceptions\ProtectedRoleException;
use App\Modules\Access\Domain\Exceptions\RoleInUseException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Repository is mocked (no database); Laravel's TestCase is only needed because
 * spatie's Role model reads its table name from config.
 */
final class RoleUseCasesTest extends TestCase
{
    private RoleRepositoryInterface&MockObject $roles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->roles = $this->createMock(RoleRepositoryInterface::class);
    }

    #[Test]
    public function system_roles_cannot_be_updated(): void
    {
        $this->roles->method('getById')->willReturn($this->role('admin'));
        $this->roles->expects($this->never())->method('update');

        $this->expectException(ProtectedRoleException::class);

        (new UpdateRoleUseCase($this->roles))->execute(1, new RoleData('admin', []));
    }

    #[Test]
    public function system_roles_cannot_be_deleted(): void
    {
        $this->roles->method('getById')->willReturn($this->role('viewer'));
        $this->roles->expects($this->never())->method('delete');

        $this->expectException(ProtectedRoleException::class);

        (new DeleteRoleUseCase($this->roles))->execute(2);
    }

    #[Test]
    public function a_role_assigned_to_users_cannot_be_deleted(): void
    {
        $this->roles->method('getById')->willReturn($this->role('editor'));
        $this->roles->method('hasUsers')->willReturn(true);
        $this->roles->expects($this->never())->method('delete');

        $this->expectException(RoleInUseException::class);

        (new DeleteRoleUseCase($this->roles))->execute(3);
    }

    #[Test]
    public function an_unused_custom_role_is_deleted(): void
    {
        $role = $this->role('editor');
        $this->roles->method('getById')->willReturn($role);
        $this->roles->method('hasUsers')->willReturn(false);
        $this->roles->expects($this->once())->method('delete')->with($role);

        (new DeleteRoleUseCase($this->roles))->execute(3);
    }

    private function role(string $name): Role
    {
        $role = new Role;
        $role->setRawAttributes(['id' => 1, 'name' => $name, 'guard_name' => 'api']);

        return $role;
    }
}
