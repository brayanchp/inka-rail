<?php

declare(strict_types=1);

namespace App\Modules\Access\Domain\DTOs;

/**
 * Data to create or update a user. On update a null password keeps the current one.
 */
final readonly class UserData
{
    /**
     * @param  list<string>  $roles  role names
     */
    public function __construct(
        public string $name,
        public string $email,
        #[\SensitiveParameter]
        public ?string $password,
        public array $roles,
    ) {}
}
