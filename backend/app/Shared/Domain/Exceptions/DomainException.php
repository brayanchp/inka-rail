<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

use RuntimeException;

/**
 * Base class for business errors. Domain code throws these without knowing
 * anything about HTTP; the presentation layer decides how to render them.
 */
abstract class DomainException extends RuntimeException
{
    /**
     * Stable, machine readable identifier sent to API clients.
     */
    abstract public function errorCode(): string;

    /**
     * Extra context for the client (never sensitive data).
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}
