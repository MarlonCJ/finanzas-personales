<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'demo@finanzas.test'],
            [
                'name' => 'Usuario Demo',
                'default_currency' => 'COP',
                'password' => 'Password123!',
            ]
        );

        $this->call([
            CategorySeeder::class,
        ]);
    }
}
