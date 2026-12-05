<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

use Throwable;

/**
 * An external provider could not be reached or answered with an error.
 */
final class ExternalServiceUnavailableException extends DomainException
{
    public function __construct(
        private readonly string $service,
        ?Throwable $previous = null,
    ) {
        parent::__construct(sprintf('The external service "%s" is not available right now.', $service), 0, $previous);
    }

    public function errorCode(): string
    {
        return 'external_service_unavailable';
    }

    public function details(): array
    {
        return ['service' => $this->service];
    }
}
