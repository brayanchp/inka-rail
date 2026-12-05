<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Resources;

use App\Modules\Football\Infrastructure\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Player
 */
final class PlayerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'position' => $this->position,
            'shirt_number' => $this->shirt_number,
            // True while the background job has not fetched this player's details (shirt number) yet.
            'details_pending' => $this->details_synced_at === null,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'nationality' => $this->nationality,
            'team' => $this->whenLoaded('team', fn () => $this->team === null ? null : [
                'id' => $this->team->id,
                'name' => $this->team->name,
                'short_name' => $this->team->short_name,
                'tla' => $this->team->tla,
                'crest' => $this->team->crest,
            ]),
        ];
    }
}
