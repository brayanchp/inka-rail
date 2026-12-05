<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Resources;

use App\Modules\Access\Domain\Enums\SystemRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/**
 * @mixin Role
 */
final class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_system' => SystemRole::isSystem($this->name),
            'permissions' => $this->permissions->pluck('name')->sort()->values(),
            'users_count' => $this->whenCounted('users'),
        ];
    }
}
