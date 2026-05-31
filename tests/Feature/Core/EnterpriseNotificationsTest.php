<?php

namespace Tests\Feature\Core;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Core\Services\NotificationService;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EnterpriseNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_authenticated_user_accesses_notification_center(): void
    {
        $user = $this->userWithRole('administrator');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Central de Notificações');
    }

    public function test_user_without_permission_cannot_access_notification_center(): void
    {
        $user = User::factory()->create([
            'role' => 'guest',
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertForbidden();
    }

    public function test_notification_appears_and_unread_count_works(): void
    {
        $user = $this->userWithRole('administrator');

        app(NotificationService::class)->notifyUser($user, [
            'title' => 'Comunicação administrativa',
            'message' => 'Mensagem real da central.',
            'category' => 'administration',
            'severity' => 'info',
        ]);

        $this->assertSame(1, app(NotificationService::class)->unreadCount($user));

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Comunicação administrativa');
    }

    public function test_mark_as_read_and_mark_all_as_read(): void
    {
        $user = $this->userWithRole('administrator');
        $service = app(NotificationService::class);

        $first = $service->notifyUser($user, ['title' => 'Primeira', 'message' => 'A', 'category' => 'system', 'severity' => 'info']);
        $service->notifyUser($user, ['title' => 'Segunda', 'message' => 'B', 'category' => 'system', 'severity' => 'warning']);

        $this->actingAs($user)->patch(route('notifications.read', $first->id))->assertRedirect();
        $this->assertSame(1, $service->unreadCount($user->refresh()));

        $this->actingAs($user)->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $service->unreadCount($user->refresh()));
    }

    public function test_preferences_are_saved_and_security_cannot_be_disabled(): void
    {
        $user = $this->userWithRole('doctor');

        $this->actingAs($user)
            ->put(route('profile.notifications.update'), [
                'preferences' => [
                    'security' => ['enabled' => false, 'database_enabled' => false, 'email_enabled' => false, 'toast_enabled' => false],
                    'clinical' => ['enabled' => true, 'database_enabled' => true, 'email_enabled' => true, 'toast_enabled' => false],
                ],
            ])
            ->assertRedirect();

        $security = NotificationPreference::query()->where('user_id', $user->id)->where('category', 'security')->first();
        $clinical = NotificationPreference::query()->where('user_id', $user->id)->where('category', 'clinical')->first();

        $this->assertTrue($security->enabled);
        $this->assertTrue($security->database_enabled);
        $this->assertTrue($clinical->email_enabled);
    }

    public function test_administrative_notification_generates_audit_log(): void
    {
        $user = $this->userWithRole('administrator');

        app(NotificationService::class)->notifyUser($user, [
            'title' => 'Ação administrativa',
            'message' => 'Registro administrativo auditável.',
            'category' => 'administration',
            'severity' => 'warning',
        ]);

        $this->assertTrue(AuditLog::query()->where('event', 'notifications.sent')->exists());
    }

    public function test_email_notification_uses_queue_without_breaking_database_channel(): void
    {
        Queue::fake();

        $user = $this->userWithRole('administrator');
        NotificationPreference::query()->create([
            'user_id' => $user->id,
            'category' => 'security',
            'channel' => 'database',
            'enabled' => true,
            'database_enabled' => true,
            'email_enabled' => true,
            'toast_enabled' => true,
        ]);

        app(NotificationService::class)->notifyUser($user, [
            'title' => 'Alerta com email',
            'message' => 'Email deve ser enfileirado sem impedir painel.',
            'category' => 'security',
            'severity' => 'critical',
            'mail' => true,
        ]);

        $this->assertSame(1, $user->notifications()->count());
        Queue::assertPushed(SendQueuedNotifications::class);
    }

    public function test_dashboard_and_topbar_receive_notification_data(): void
    {
        $user = $this->userWithRole('administrator');

        app(NotificationService::class)->notifyUser($user, [
            'title' => 'Pendência no painel',
            'message' => 'Aparece no contador.',
            'category' => 'system',
            'severity' => 'info',
        ]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Notificações não lidas')
            ->assertSee('1 não lidas');
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create([
            'role' => $roleName,
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
