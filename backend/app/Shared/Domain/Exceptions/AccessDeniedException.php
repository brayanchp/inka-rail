<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

/**
 * The caller is known but is not allowed to do this (rendered as 403).
 */
abstract class AccessDeniedException extends DomainException {}
