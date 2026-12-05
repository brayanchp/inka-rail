<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

final class ResourceNotFoundException extends DomainException
{
    public function __construct(
        private readonly string $resource,
        private readonly int|string $id,
    ) {
        parent::__construct(sprintf('%s with id "%s" was not found.', ucfirst($resource), $id));
    }

    public function errorCode(): string
    {
        return 'resource_not_found';
    }

    public function details(): array
    {
        return ['resource' => $this->resource, 'id' => $this->id];
    }
}
