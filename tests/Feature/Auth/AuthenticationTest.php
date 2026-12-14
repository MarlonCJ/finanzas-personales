<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_default_categories(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Ana Gómez',
            'email' => 'ana@example.com',
            'default_currency' => 'COP',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('COP', $user->default_currency);
        $this->assertGreaterThan(10, $user->categories()->count());
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Incorrecta999',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPassword1',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Carlos Pérez',
                'email' => 'carlos@example.com',
                'default_currency' => 'USD',
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('Carlos Pérez', $user->name);
        $this->assertSame('carlos@example.com', $user->email);
        $this->assertSame('USD', $user->default_currency);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'OldPassword1',
                'password' => 'NewPassword9',
                'password_confirmation' => 'NewPassword9',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('NewPassword9', $user->fresh()->password));
    }
}
