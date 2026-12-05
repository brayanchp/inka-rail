<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain\DTOs;

final readonly class LoginCredentials
{
    public function __construct(
        public string $email,
        #[\SensitiveParameter]
        public string $password,
    ) {}
}
