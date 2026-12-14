<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\DefaultCategorySeederService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly DefaultCategorySeederService $categorySeeder
    ) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => trim((string) $validated['name']),
                'email' => (string) $validated['email'],
                'default_currency' => (string) ($validated['default_currency'] ?? 'COP'),
                'password' => (string) $validated['password'],
            ]);

            $this->categorySeeder->seedForUser($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', '¡Bienvenido! Tu cuenta ha sido creada con categorías iniciales listas para usar.');
    }
}
