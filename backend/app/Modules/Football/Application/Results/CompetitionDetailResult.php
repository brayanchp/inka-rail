<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\Results;

use App\Modules\Football\Domain\DTOs\DataFreshness;
use App\Modules\Football\Infrastructure\Models\Competition;

final readonly class CompetitionDetailResult
{
    public function __construct(
        public Competition $competition,
        public DataFreshness $freshness,
    ) {}
}
