<?php

namespace App\Http\Middleware;

use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePatientPortalAccountIsActive
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('patient')->user();

        if ($account instanceof PatientPortalAccount && ! $account->isActive()) {
            $this->auditLogger->log([
                'event' => 'patient_portal.inactive_session_blocked',
                'auditable' => $account,
                'metadata' => [
                    'patient_id' => $account->patient_id,
                    'portal_account_id' => $account->id,
                    'unit_id' => $account->unit_id,
                ],
                'request' => $request,
                'user_id' => null,
                'status' => 'blocked',
                'severity' => 'warning',
            ]);

            Auth::guard('patient')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('patient-portal.login')->withErrors([
                'email' => 'Seu acesso ao portal está inativo.',
            ]);
        }

        return $next($request);
    }
}
