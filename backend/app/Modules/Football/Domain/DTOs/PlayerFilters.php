<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

final readonly class PlayerFilters
{
    public function __construct(
        public ?string $search = null,
        public ?int $teamId = null,
        public ?string $position = null,
        public int $perPage = 20,
    ) {}
}
