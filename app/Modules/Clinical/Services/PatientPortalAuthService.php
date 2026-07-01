<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PatientPortalAuthService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function login(array $credentials, Request $request): PatientPortalAccount
    {
        if (! Auth::guard('patient')->attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'active' => true], (bool) ($credentials['remember'] ?? false))) {
            throw ValidationException::withMessages(['email' => 'Credenciais inválidas ou acesso inativo.']);
        }

        $request->session()->regenerate();
        /** @var PatientPortalAccount $account */
        $account = Auth::guard('patient')->user();
        $account->markLogin($request->ip());
        $this->auditLogger->log(['event' => 'patient_portal.login', 'auditable' => $account, 'metadata' => $this->meta($account), 'request' => $request, 'user_id' => null]);

        return $account;
    }

    public function logout(Request $request): void
    {
        $account = Auth::guard('patient')->user();
        if ($account) {
            $this->auditLogger->log(['event' => 'patient_portal.logout', 'auditable' => $account, 'metadata' => $this->meta($account), 'request' => $request, 'user_id' => null]);
        }
        Auth::guard('patient')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function sendResetLink(string $email, Request $request): void
    {
        $account = PatientPortalAccount::query()
            ->where('email', $email)
            ->where('active', true)
            ->first();

        if (! $account) {
            $this->auditLogger->info('patient_portal.password_reset_requested_unknown', null, [
                'email_hash' => hash('sha256', mb_strtolower($email)),
            ], $request);

            return;
        }

        $token = Password::broker('patients_portal')->createToken($account);
        $account->forceFill([
            'metadata' => array_merge($account->metadata ?? [], [
                'last_password_reset_url' => route('patient-portal.password.reset', $token, false),
                'last_password_reset_requested_at' => now()->toIso8601String(),
            ]),
        ])->save();

        $this->auditLogger->info('patient_portal.password_reset_requested', $account, $this->meta($account), $request);
    }

    public function resetPassword(array $data, Request $request): PatientPortalAccount
    {
        $account = PatientPortalAccount::query()
            ->where('email', $data['email'])
            ->where('active', true)
            ->first();

        if (! $account || ! Password::broker('patients_portal')->tokenExists($account, $data['token'])) {
            $this->auditLogger->blocked('patient_portal.password_reset_invalid', $account, [
                'email_hash' => hash('sha256', mb_strtolower((string) ($data['email'] ?? ''))),
            ], $request);

            throw ValidationException::withMessages(['email' => 'Token inválido, expirado ou conta inativa.']);
        }

        $account->forceFill([
            'password' => Hash::make($data['password']),
            'password_changed_at' => now(),
            'metadata' => array_diff_key($account->metadata ?? [], array_flip([
                'last_password_reset_url',
                'last_password_reset_requested_at',
            ])),
        ])->save();

        Password::broker('patients_portal')->deleteToken($account);
        $this->auditLogger->success('patient_portal.password_reset_completed', $account, $this->meta($account), $request);

        return $account->refresh();
    }

    public function resetPasswordRules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->mixedCase()->numbers()],
        ];
    }

    private function meta(PatientPortalAccount $account): array
    {
        return ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'unit_id' => $account->unit_id];
    }
}
