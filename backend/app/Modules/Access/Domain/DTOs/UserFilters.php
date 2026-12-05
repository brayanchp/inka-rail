<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\DTOs;

final readonly class UserFilters
{
    public function __construct(
        public ?string $search = null,
        public ?string $role = null,
        public ?bool $isActive = null,
        public int $perPage = 15,
    ) {}
}
