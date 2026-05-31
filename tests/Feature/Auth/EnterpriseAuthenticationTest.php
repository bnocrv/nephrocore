<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnterpriseAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_enterprise_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123'),
            'role' => 'master',
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password123',
            'remember' => true,
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_user_can_open_profile(): void
    {
        $user = User::factory()->create([
            'role' => 'master',
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Meu Perfil')
            ->assertSee($user->email);
    }
}
