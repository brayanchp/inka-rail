<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

/**
 * The action clashes with the current state of the data (rendered as 409).
 */
abstract class ConflictException extends DomainException {}
