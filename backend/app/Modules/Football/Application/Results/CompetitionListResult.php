<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\Results;

use App\Modules\Football\Domain\DTOs\DataFreshness;
use App\Modules\Football\Infrastructure\Models\Competition;
use Illuminate\Support\Collection;

final readonly class CompetitionListResult
{
    /**
     * @param  Collection<int, Competition>  $competitions
     */
    public function __construct(
        public Collection $competitions,
        public DataFreshness $freshness,
    ) {}
}
