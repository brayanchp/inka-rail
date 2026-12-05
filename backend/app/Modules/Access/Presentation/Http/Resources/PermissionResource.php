<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Resources;

use App\Modules\Access\Domain\Enums\PermissionName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read PermissionName $resource
 */
final class PermissionResource extends JsonResource
{
    /**
     * @return array<string, string>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->value,
            'subject' => $this->resource->subject(),
            'action' => $this->resource->action(),
            'label' => $this->resource->label(),
        ];
    }
}
