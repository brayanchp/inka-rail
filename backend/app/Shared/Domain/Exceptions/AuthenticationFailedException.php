<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

/**
 * The caller could not prove who they are (rendered as 401).
 */
abstract class AuthenticationFailedException extends DomainException {}
