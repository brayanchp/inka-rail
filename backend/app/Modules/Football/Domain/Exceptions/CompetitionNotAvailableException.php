<?php

declare(strict_types=1);

namespace App\Modules\Football\Domain\Exceptions;

use App\Shared\Domain\Exceptions\DomainException;

/**
 * The provider knows the competition but the current API plan does not include it.
 */
final class CompetitionNotAvailableException extends DomainException
{
    public function __construct(private readonly string $competition)
    {
        parent::__construct(sprintf('The competition "%s" is not included in the football-data.org plan in use.', $competition));
    }

    public function errorCode(): string
    {
        return 'competition_not_available';
    }

    public function details(): array
    {
        return ['competition' => $this->competition];
    }
}
