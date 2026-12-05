<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

final readonly class TeamFilters
{
    public function __construct(
        public ?string $search = null,
        public ?int $competitionId = null,
        public int $perPage = 20,
    ) {}
}
