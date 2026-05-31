<?php

namespace App\Services\Security;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserAdministrationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly MasterProtectionService $masterProtectionService,
        private readonly SessionManagementService $sessionManagementService,
    ) {}

    public function activate(User $user, Request $request): User
    {
        $oldValues = $user->only(['active', 'is_active']);

        $user->forceFill([
            'active' => true,
            'is_active' => true,
            'updated_by' => $request->user()?->id,
        ])->save();

        $this->auditLogService->record('user.activated', $user, $oldValues, $user->only(['active', 'is_active']), $request);
        app(NotificationService::class)->notifyAdmins([
            'title' => 'Usuário reativado',
            'message' => "A conta de {$user->full_name} foi reativada.",
            'category' => 'administration',
            'severity' => 'success',
            'metadata' => ['target_user_id' => $user->id],
            'action_url' => route('administration.users.show', $user),
            'action_label' => 'Ver usuário',
        ]);

        return $user;
    }

    public function deactivate(User $user, Request $request): User
    {
        $actor = $request->user();
        $this->masterProtectionService->assertCanDeactivate($actor, $user);

        $oldValues = $user->only(['active', 'is_active']);

        $user->forceFill([
            'active' => false,
            'is_active' => false,
            'updated_by' => $actor?->id,
        ])->save();

        $this->sessionManagementService->forceLogout($user);
        $this->auditLogService->record('user.deactivated', $user, $oldValues, $user->only(['active', 'is_active']), $request);
        app(NotificationService::class)->notifyAdmins([
            'title' => 'Usuário desativado',
            'message' => "A conta de {$user->full_name} foi desativada e sessões ativas foram encerradas.",
            'category' => 'administration',
            'severity' => 'warning',
            'metadata' => ['target_user_id' => $user->id],
            'action_url' => route('administration.users.show', $user),
            'action_label' => 'Ver usuário',
        ]);

        return $user;
    }

    public function resetPassword(User $user, Request $request): string
    {
        $actor = $request->user();
        $this->masterProtectionService->assertCanBeManagedBy($actor, $user);

        $temporaryPassword = Str::password(14, symbols: true);

        DB::transaction(function () use ($user, $request, $temporaryPassword): void {
            $user->forceFill([
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'password_changed_at' => now(),
                'updated_by' => $request->user()?->id,
            ])->save();

            $this->sessionManagementService->forceLogout($user, $request->session()->getId());
            $this->auditLogService->record('user.password_reset', $user, [], ['must_change_password' => true], $request);
        });

        app(NotificationService::class)->notifyAdmins([
            'title' => 'Reset administrativo de senha',
            'message' => "Senha temporária gerada para {$user->full_name}. O conteúdo da senha não é enviado por notificação.",
            'category' => 'security',
            'severity' => 'warning',
            'metadata' => ['target_user_id' => $user->id],
            'action_url' => route('administration.users.show', $user),
            'action_label' => 'Ver usuário',
        ]);

        return $temporaryPassword;
    }

    public function forceLogout(User $user, Request $request): int
    {
        $actor = $request->user();
        $this->masterProtectionService->assertCanForceLogout($actor, $user);

        $count = $this->sessionManagementService->forceLogout(
            $user,
            $actor?->is($user) ? $request->session()->getId() : null
        );

        $this->auditLogService->record('user.force_logout', $user, [], ['sessions_closed' => $count], $request);
        app(NotificationService::class)->notifyAdmins([
            'title' => 'Logout forçado executado',
            'message' => "Sessões de {$user->full_name} foram encerradas administrativamente.",
            'category' => 'security',
            'severity' => $count > 0 ? 'warning' : 'info',
            'metadata' => ['target_user_id' => $user->id, 'sessions_closed' => $count],
        ]);

        return $count;
    }
}
