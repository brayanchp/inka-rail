<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id football-data id
 * @property string $name
 */
#[Fillable([
    'id', 'name', 'short_name', 'tla', 'crest', 'address',
    'website', 'founded', 'club_colors', 'venue', 'area_name',
])]
class Team extends Model
{
    public $incrementing = false;

    /**
     * @return HasMany<Player, $this>
     */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<Competition, $this>
     */
    public function competitions(): BelongsToMany
    {
        return $this->belongsToMany(Competition::class);
    }
}
