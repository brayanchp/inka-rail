<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

/**
 * The request quota of an external provider is exhausted for now.
 */
final class ExternalRateLimitExceededException extends DomainException
{
    public function __construct(
        private readonly string $service,
        private readonly int $retryAfterSeconds,
    ) {
        parent::__construct(sprintf(
            'The request limit of "%s" was reached. Try again in %d seconds.',
            $service,
            $retryAfterSeconds,
        ));
    }

    public function errorCode(): string
    {
        return 'external_rate_limit_exceeded';
    }

    public function retryAfterSeconds(): int
    {
        return $this->retryAfterSeconds;
    }

    public function details(): array
    {
        return ['service' => $this->service, 'retry_after' => $this->retryAfterSeconds];
    }
}
