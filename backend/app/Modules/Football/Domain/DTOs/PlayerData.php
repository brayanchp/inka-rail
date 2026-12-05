<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

final readonly class PlayerData
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $position = null,
        public ?int $shirtNumber = null,
        public ?string $dateOfBirth = null,
        public ?string $nationality = null,
    ) {}
}
