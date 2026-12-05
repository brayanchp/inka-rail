<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Contracts;

use App\Modules\Football\Domain\DTOs\PlayerFilters;
use App\Modules\Football\Infrastructure\Models\Player;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlayerRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, Player>
     */
    public function paginate(PlayerFilters $filters): LengthAwarePaginator;
}
