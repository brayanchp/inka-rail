<?php

declare(strict_types=1);

namespace Tests\Feature\Shared;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ApiErrorFormatTest extends TestCase
{
    #[Test]
    public function unknown_routes_return_the_standard_json_error(): void
    {
        $this->getJson('/does-not-exist')
            ->assertNotFound()
            ->assertExactJson([
                'error' => [
                    'status' => 404,
                    'code' => 'not_found',
                    'message' => 'The requested resource was not found.',
                    'details' => [],
                ],
            ]);
    }

    #[Test]
    public function errors_are_json_even_when_the_client_does_not_ask_for_it(): void
    {
        $this->get('/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('error.code', 'not_found');
    }
}
