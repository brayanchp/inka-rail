<?php

use Illuminate\Database\Migrations\Migration;
use Laravel\Passport\ClientRepository;

/**
 * Passport needs a personal access client to issue the SPA tokens.
 * Creating it in a migration means no manual `passport:client` step.
 */
return new class extends Migration
{
    private const string PROVIDER = 'users';

    public function up(): void
    {
        $clients = app(ClientRepository::class);

        try {
            $clients->personalAccessClient(self::PROVIDER);
        } catch (RuntimeException) {
            $clients->createPersonalAccessGrantClient('SPA personal access client', self::PROVIDER);
        }
    }

    public function down(): void
    {
        // Revoking the client would invalidate every issued token; left intentionally empty.
    }
};
