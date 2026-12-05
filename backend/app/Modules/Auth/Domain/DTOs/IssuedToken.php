<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\DTOs;

use DateTimeImmutable;

final readonly class IssuedToken
{
    public const string TYPE = 'Bearer';

    public function __construct(
        public string $accessToken,
        public ?DateTimeImmutable $expiresAt,
    ) {}
}
