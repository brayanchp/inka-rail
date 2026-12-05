<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

/**
 * A competition as received from the provider. Fields the source does not send are null
 * and are not overwritten in storage.
 */
final readonly class CompetitionData
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $code = null,
        public ?string $type = null,
        public ?string $emblem = null,
        public ?string $plan = null,
        public ?string $areaName = null,
        public ?string $areaCode = null,
        public ?string $areaFlag = null,
        public ?string $seasonStart = null,
        public ?string $seasonEnd = null,
    ) {}
}
