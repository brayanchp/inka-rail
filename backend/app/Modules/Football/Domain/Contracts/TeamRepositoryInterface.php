<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Contracts;

use App\Modules\Football\Domain\DTOs\TeamFilters;
use App\Modules\Football\Infrastructure\Models\Team;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TeamRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, Team>
     */
    public function paginate(TeamFilters $filters): LengthAwarePaginator;

    /**
     * Team with its players and competitions.
     *
     * @throws ResourceNotFoundException
     */
    public function getById(int $id): Team;
}
