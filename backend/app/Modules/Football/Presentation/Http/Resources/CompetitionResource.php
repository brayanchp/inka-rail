<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Resources;

use App\Modules\Football\Infrastructure\Models\Competition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Competition
 */
final class CompetitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'emblem' => $this->emblem,
            'area' => [
                'name' => $this->area_name,
                'code' => $this->area_code,
                'flag' => $this->area_flag,
            ],
            'season' => [
                'start' => $this->season_start?->toDateString(),
                'end' => $this->season_end?->toDateString(),
            ],
            'imported_at' => $this->teams_synced_at?->toAtomString(),
            'teams_count' => $this->whenCounted('teams'),
            'teams' => TeamResource::collection($this->whenLoaded('teams')),
        ];
    }
}
