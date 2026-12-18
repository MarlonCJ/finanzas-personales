<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UserAccountService
{
    public function __construct(
        private readonly DefaultCategorySeederService $categorySeeder
    ) {}

    /**
     * Lista todas las cuentas de usuario registradas en esta instalación de Fynanzia.
     *
     * @return Collection<int, User>
     */
    public function listAccounts(): Collection
    {
        return User::query()
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'default_currency', 'created_at']);
    }

    /**
     * Crea una nueva cuenta de usuario independiente con sus categorías y preferencias iniciales.
     *
     * @param  array{name: string, email: string, password: string, default_currency?: string}  $data
     */
    public function createAccount(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => trim((string) $data['name']),
                'email' => mb_strtolower(trim((string) $data['email'])),
                'default_currency' => (string) ($data['default_currency'] ?? 'COP'),
                'password' => (string) $data['password'],
            ]);

            $this->categorySeeder->seedForUser($user);

            $user->setting()->firstOrCreate(
                ['user_id' => $user->id],
                UserSetting::defaults()
            );

            return $user;
        });
    }
}
