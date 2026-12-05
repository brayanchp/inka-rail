<?php

namespace Database\Seeders;

use App\Modules\Access\Infrastructure\Database\Seeders\UserSeeder;
use Illuminate\Database\Seeder;

/**
 * Entry point for `php artisan db:seed`. Each module owns its seeders;
 * they are registered here in dependency order.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
