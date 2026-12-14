<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Services\DefaultCategorySeederService;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(DefaultCategorySeederService $seederService): void
    {
        User::query()->each(function (User $user) use ($seederService): void {
            $seederService->seedForUser($user);
        });
    }
}
