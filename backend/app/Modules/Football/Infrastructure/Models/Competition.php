<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id football-data id
 * @property ?string $code
 * @property string $name
 * @property ?Carbon $teams_synced_at
 */
#[Fillable([
    'id', 'code', 'name', 'type', 'emblem', 'plan',
    'area_name', 'area_code', 'area_flag', 'season_start', 'season_end', 'listed_at', 'teams_synced_at',
])]
class Competition extends Model
{
    public $incrementing = false;

    /**
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'season_start' => 'date',
            'season_end' => 'date',
            'listed_at' => 'datetime',
            'teams_synced_at' => 'datetime',
        ];
    }
}
