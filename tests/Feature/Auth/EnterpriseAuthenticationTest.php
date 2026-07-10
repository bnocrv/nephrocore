<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123'),
            'role' => 'operator',
            'active' => false,
            'is_active' => false,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_mandatory_password_change_blocks_panel_until_updated(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123'),
            'role' => 'operator',
            'active' => true,
            'is_active' => true,
            'must_change_password' => true,
            'password_changed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('password.force.edit'));

        $this->actingAs($user)
            ->from(route('password.force.edit'))
            ->put(route('password.force.update'), [
                'current_password' => 'Password123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('home'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_password_reset_invalidates_existing_sessions(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123'),
            'role' => 'operator',
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'reset-target-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => now()->getTimestamp(),
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'ResetPassword123',
            'password_confirmation' => 'ResetPassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('ResetPassword123', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'reset-target-session']);
    }
}
