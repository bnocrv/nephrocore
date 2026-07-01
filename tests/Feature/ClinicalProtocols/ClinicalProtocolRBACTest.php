<?php

namespace Tests\Feature\ClinicalProtocols;

use App\Models\Security\Role;
use App\Models\User;
use Database\Seeders\ClinicalProtocolSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClinicalProtocolRBACTest extends TestCase
{
    use DatabaseTransactions;

    public function test_roles_follow_protocol_permissions(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(ClinicalProtocolSeeder::class);

        $doctor = $this->userWithRole('doctor');
        $nurse = $this->userWithRole('nurse');
        $auditor = $this->userWithRole('auditor');

        $this->actingAs($doctor)->get(route('clinical-protocols.dashboard'))->assertOk()->assertSee('Protocolos clínicos automatizados');
        $this->actingAs($nurse)->get(route('clinical-protocols.recommendations'))->assertOk();
        $this->actingAs($auditor)->get(route('clinical-protocols.executions'))->assertOk();

        $this->assertTrue($doctor->hasPermission('clinical_protocols.approve'));
        $this->assertFalse($nurse->hasPermission('clinical_protocols.approve'));
        $this->assertFalse($auditor->hasPermission('clinical_protocols.execute'));
        $this->assertTrue($auditor->hasPermission('clinical_protocols.audit'));
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
