<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id football-data id
 * @property ?int $team_id
 * @property string $name
 * @property ?string $position
 * @property ?int $shirt_number
 */
#[Fillable([
    'id', 'team_id', 'name', 'position', 'shirt_number', 'date_of_birth', 'nationality', 'details_synced_at',
])]
class Player extends Model
{
    public $incrementing = false;

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'details_synced_at' => 'datetime'];
    }
}
