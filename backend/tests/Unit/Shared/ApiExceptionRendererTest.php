<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use App\Shared\Presentation\Http\ApiExceptionRenderer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

final class ApiExceptionRendererTest extends TestCase
{
    private ApiExceptionRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->renderer = new ApiExceptionRenderer;
    }

    #[Test]
    public function it_renders_not_found_domain_errors_as_404(): void
    {
        $response = $this->renderer->render(new ResourceNotFoundException('team', 99));

        $this->assertError($response, 404, 'resource_not_found');
        $this->assertSame(['resource' => 'team', 'id' => 99], $response->getData(true)['error']['details']);
    }

    #[Test]
    public function it_renders_external_rate_limit_as_429_with_retry_after(): void
    {
        $response = $this->renderer->render(new ExternalRateLimitExceededException('football-data', 42));

        $this->assertError($response, 429, 'external_rate_limit_exceeded');
        $this->assertSame('42', $response->headers->get('Retry-After'));
    }

    #[Test]
    public function it_renders_external_outages_as_503(): void
    {
        $response = $this->renderer->render(new ExternalServiceUnavailableException('football-data'));

        $this->assertError($response, 503, 'external_service_unavailable');
    }

    #[Test]
    public function it_renders_validation_errors_as_422_with_field_messages(): void
    {
        $validator = Validator::make([], ['email' => 'required']);

        $response = $this->renderer->render(new ValidationException($validator));

        $this->assertError($response, 422, 'validation_failed');
        $this->assertArrayHasKey('email', $response->getData(true)['error']['details']);
    }

    #[Test]
    public function it_renders_auth_errors_as_401_and_403(): void
    {
        $this->assertError($this->renderer->render(new AuthenticationException), 401, 'unauthenticated');
        $this->assertError($this->renderer->render(new AccessDeniedHttpException), 403, 'forbidden');
    }

    #[Test]
    public function it_hides_internal_messages_of_unexpected_errors(): void
    {
        config(['app.debug' => false]);

        $response = $this->renderer->render(new RuntimeException('SQLSTATE secret details'));

        $this->assertError($response, 500, 'server_error');
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
    }

    private function assertError(JsonResponse $response, int $status, string $code): void
    {
        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame($status, $response->getData(true)['error']['status']);
        $this->assertSame($code, $response->getData(true)['error']['code']);
    }
}
