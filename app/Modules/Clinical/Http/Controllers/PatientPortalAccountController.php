<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\CreatePatientPortalAccountRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientPortalAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PatientPortalAccountController extends Controller
{
    public function store(CreatePatientPortalAccountRequest $request, Patient $patient, PatientPortalAccountService $service): RedirectResponse
    {
        $service->create($patient, $request->validated() + ['active' => false], $request->user(), $request);

        return back()->with('success', 'Conta do portal criada.');
    }

    public function invite(Request $request, Patient $patient, PatientPortalAccountService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('patient_portal.send_invite'), 403);
        abort_unless($patient->portalAccount, 404);
        $account = $service->invite($patient->portalAccount, $request->user(), $request);

        return back()->with('success', 'Convite gerado. Link local: '.url($account->metadata['last_invitation_url'] ?? '/portal/login'));
    }

    public function deactivate(Request $request, Patient $patient, PatientPortalAccountService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('patient_portal.deactivate'), 403);
        abort_unless($patient->portalAccount, 404);
        $service->deactivate($patient->portalAccount, $request->user(), $request);

        return back()->with('warning', 'Acesso do portal desativado.');
    }

    public function reactivate(Request $request, Patient $patient, PatientPortalAccountService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('patient_portal.deactivate'), 403);
        abort_unless($patient->portalAccount, 404);
        $service->reactivate($patient->portalAccount, $request->user(), $request);

        return back()->with('success', 'Acesso do portal reativado.');
    }

    public function resetPassword(Request $request, Patient $patient, PatientPortalAccountService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('patient_portal.reset_access'), 403);
        abort_unless($patient->portalAccount, 404);
        $account = $service->resetAccess($patient->portalAccount, $request->user(), $request);

        return back()->with('warning', 'Acesso resetado. Link local: '.url($account->metadata['last_invitation_url'] ?? '/portal/login'));
    }
}
