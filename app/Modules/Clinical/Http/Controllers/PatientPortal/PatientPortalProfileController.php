<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\UpdatePatientPortalProfileRequest;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PatientPortalProfileController extends Controller
{
    public function show(): View
    {
        return view('patient-portal.profile', ['account' => auth('patient')->user()->load('patient.unit')]);
    }

    public function update(UpdatePatientPortalProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $account = auth('patient')->user();
        $account->forceFill(['email' => $request->validated('email')])->save();
        $account->patient->forceFill(['phone' => $request->validated('phone') ?: $account->patient->phone])->save();
        $audit->log(['event' => 'patient_portal.profile_updated', 'auditable' => $account, 'metadata' => ['patient_id' => $account->patient_id, 'portal_account_id' => $account->id, 'unit_id' => $account->unit_id], 'request' => $request, 'user_id' => null]);

        return back()->with('success', 'Preferências básicas atualizadas.');
    }
}
