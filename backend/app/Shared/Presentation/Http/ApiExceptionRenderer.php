<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http;

use App\Shared\Domain\Exceptions\AccessDeniedException;
use App\Shared\Domain\Exceptions\AuthenticationFailedException;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainException;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns any exception into the single JSON error format used by the API:
 *
 * { "error": { "status": 404, "code": "resource_not_found", "message": "...", "details": {} } }
 */
final class ApiExceptionRenderer
{
    /**
     * HTTP status for each domain exception family (matched with instanceof, first match wins).
     * Anything not listed is a business rule violation.
     *
     * @var array<class-string<DomainException>, int>
     */
    private const array DOMAIN_STATUS = [
        AuthenticationFailedException::class => 401,
        AccessDeniedException::class => 403,
        ResourceNotFoundException::class => 404,
        ConflictException::class => 409,
        ExternalRateLimitExceededException::class => 429,
        ExternalServiceUnavailableException::class => 503,
    ];

    private const int DEFAULT_DOMAIN_STATUS = 422;

    /**
     * Generic codes/messages for framework HTTP errors, so internals (model names, routes) never leak.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const array HTTP_ERRORS = [
        400 => ['bad_request', 'The request is not valid.'],
        401 => ['unauthenticated', 'You must be logged in to access this resource.'],
        403 => ['forbidden', 'You do not have permission to perform this action.'],
        404 => ['not_found', 'The requested resource was not found.'],
        405 => ['method_not_allowed', 'This HTTP method is not allowed for this route.'],
        429 => ['too_many_requests', 'Too many requests. Please slow down.'],
        503 => ['service_unavailable', 'The service is temporarily unavailable.'],
    ];

    public function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => $this->respond(
                422,
                'validation_failed',
                'The given data was invalid.',
                $e->errors(),
            ),
            $e instanceof AuthenticationException => $this->fromStatus(401),
            $e instanceof DomainException => $this->fromDomain($e),
            $e instanceof HttpExceptionInterface => $this->fromStatus($e->getStatusCode(), $e->getHeaders()),
            default => $this->respond(
                500,
                'server_error',
                config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
            ),
        };
    }

    private function fromDomain(DomainException $e): JsonResponse
    {
        $status = $this->domainStatus($e);
        $headers = $e instanceof ExternalRateLimitExceededException
            ? ['Retry-After' => (string) $e->retryAfterSeconds()]
            : [];

        return $this->respond($status, $e->errorCode(), $e->getMessage(), $e->details(), $headers);
    }

    private function domainStatus(DomainException $e): int
    {
        foreach (self::DOMAIN_STATUS as $family => $status) {
            if ($e instanceof $family) {
                return $status;
            }
        }

        return self::DEFAULT_DOMAIN_STATUS;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function fromStatus(int $status, array $headers = []): JsonResponse
    {
        [$code, $message] = self::HTTP_ERRORS[$status] ?? ['http_error', 'The request could not be completed.'];

        return $this->respond($status, $code, $message, [], $headers);
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string>  $headers
     */
    private function respond(int $status, string $code, string $message, array $details = [], array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'error' => [
                'status' => $status,
                'code' => $code,
                'message' => $message,
                'details' => (object) $details,
            ],
        ], $status, $headers);
    }
}
