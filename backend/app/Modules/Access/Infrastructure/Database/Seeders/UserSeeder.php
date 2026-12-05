<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Database\Seeders;

use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts documented in the README. Idempotent: safe to run on every boot.
 */
final class UserSeeder extends Seeder
{
    public const string DEFAULT_PASSWORD = 'password';

    /**
     * @var list<array{name: string, email: string}>
     */
    private const array USERS = [
        ['name' => 'Administrador', 'email' => 'admin@inkarail.test'],
        ['name' => 'Consulta', 'email' => 'viewer@inkarail.test'],
    ];

    public function run(): void
    {
        foreach (self::USERS as $user) {
            User::query()->firstOrCreate(
                ['email' => $user['email']],
                ['name' => $user['name'], 'password' => self::DEFAULT_PASSWORD, 'is_active' => true],
            );
        }
    }
}
