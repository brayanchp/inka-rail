<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Resources;

use App\Modules\Football\Infrastructure\Models\Competition;
use App\Modules\Football\Infrastructure\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Team
 */
final class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'short_name' => $this->short_name,
            'tla' => $this->tla,
            'crest' => $this->crest,
            'area' => $this->area_name,
            'founded' => $this->founded,
            'club_colors' => $this->club_colors,
            'venue' => $this->venue,
            'address' => $this->address,
            'website' => $this->website,
            'players_count' => $this->whenCounted('players'),
            'competitions' => $this->whenLoaded('competitions', fn () => $this->competitions->map(fn (Competition $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'emblem' => $c->emblem,
            ])),
            'players' => PlayerResource::collection($this->whenLoaded('players')),
        ];
    }
}
