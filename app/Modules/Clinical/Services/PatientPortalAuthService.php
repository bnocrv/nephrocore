<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    private function meta(PatientPortalAccount $account): array
    {
        return ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'unit_id' => $account->unit_id];
    }
}
