<?php

namespace App\Services\Security;

use App\Models\User;
use App\Modules\Core\Services\NotificationService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthenticationService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function login(array $credentials, Request $request): bool
    {
        $user = User::query()->where('email', $credentials['email'] ?? null)->first();

        $attemptCredentials = [
            'email' => $credentials['email'] ?? null,
            'password' => $credentials['password'] ?? null,
        ];

        if (! Auth::attempt($attemptCredentials, $request->boolean('remember'))) {
            $this->auditLogService->record('auth.login_failed', $user, [], [
                'email' => $credentials['email'] ?? null,
            ], $request);

            return false;
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->active_for_auth) {
            Auth::logout();
            $this->auditLogService->record('auth.login_blocked_inactive', $user, [], [], $request);

            return false;
        }

        $request->session()->regenerate();

        $user->markLogin($request->ip());

        $this->auditLogService->record('auth.login', $user, [], [
            'last_login_at' => $user->last_login_at,
            'last_login_ip' => $user->last_login_ip,
        ], $request);

        if ($user->isMaster()) {
            app(NotificationService::class)->notifyMasters([
                'title' => 'Login master detectado',
                'message' => 'Um usuário master acessou o painel administrativo.',
                'category' => 'security',
                'severity' => 'warning',
                'metadata' => ['user_id' => $user->id, 'ip' => $request->ip()],
                'action_url' => route('administration.security.index'),
                'action_label' => 'Ver segurança',
            ]);
        }

        return true;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogService->record('auth.logout', $user, [], [], $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function changePassword(User $user, string $password, Request $request, bool $logoutOtherDevices = true): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
            'password_changed_at' => now(),
            'updated_by' => $user->id,
        ])->save();

        if ($logoutOtherDevices) {
            Auth::logoutOtherDevices($password);
        }

        $request->session()->forget('auth.password_confirmed_at');
        $request->session()->regenerate();

        $this->auditLogService->record('auth.password_changed', $user, [], [
            'must_change_password' => false,
        ], $request);
    }
}
