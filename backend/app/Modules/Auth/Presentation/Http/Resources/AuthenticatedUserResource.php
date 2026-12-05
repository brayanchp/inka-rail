<?php

declare(strict_types=1);

namespace App\Modules\Auth\Presentation\Http\Resources;

use App\Modules\Access\Domain\Enums\PermissionName;
use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The logged in user as the SPA needs it: profile, roles, permissions and
 * the same permissions as CASL rules ({ action, subject }) ready for createMongoAbility().
 *
 * @mixin User
 */
final class AuthenticatedUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $permissions = $this->getAllPermissions()->pluck('name')->sort()->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'roles' => $this->getRoleNames()->values(),
            'permissions' => $permissions,
            'abilities' => $permissions
                ->map(fn (string $name) => PermissionName::tryFrom($name)?->toAbilityRule())
                ->filter()
                ->values(),
        ];
    }
}
