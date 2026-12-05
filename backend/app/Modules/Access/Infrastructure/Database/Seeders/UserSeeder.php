<?php

declare(strict_types=1);

namespace App\Modules\Access\Infrastructure\Database\Seeders;

use App\Modules\Access\Domain\Enums\SystemRole;
use App\Modules\Access\Infrastructure\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts documented in the README. Idempotent: safe to run on every boot.
 */
final class UserSeeder extends Seeder
{
    public const string DEFAULT_PASSWORD = 'password';

    /**
     * @var list<array{name: string, email: string, role: SystemRole}>
     */
    private const array USERS = [
        ['name' => 'Administrador', 'email' => 'admin@inkarail.test', 'role' => SystemRole::Admin],
        ['name' => 'Consulta', 'email' => 'viewer@inkarail.test', 'role' => SystemRole::Viewer],
    ];

    public function run(): void
    {
        foreach (self::USERS as $demo) {
            $user = User::query()->firstOrCreate(
                ['email' => $demo['email']],
                ['name' => $demo['name'], 'password' => self::DEFAULT_PASSWORD, 'is_active' => true],
            );

            if (! $user->hasRole($demo['role']->value)) {
                $user->assignRole($demo['role']->value);
            }
        }
    }
}
