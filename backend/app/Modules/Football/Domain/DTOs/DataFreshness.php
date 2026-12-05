<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\DTOs;

use App\Modules\Football\Domain\Enums\DataSource;
use DateTimeInterface;

/**
 * Tells the client where the data came from and how old it is.
 * $warning is set when the provider failed and stored data was served instead.
 */
final readonly class DataFreshness
{
    public function __construct(
        public DataSource $source,
        public ?DateTimeInterface $syncedAt,
        public ?string $warning = null,
    ) {}

    public static function live(DateTimeInterface $syncedAt): self
    {
        return new self(DataSource::Provider, $syncedAt);
    }

    public static function stored(?DateTimeInterface $syncedAt, ?string $warning = null): self
    {
        return new self(DataSource::Database, $syncedAt, $warning);
    }

    public function isStale(): bool
    {
        return $this->warning !== null;
    }
}
