<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\AcceptPatientPortalInvitationRequest;
use App\Modules\Clinical\Services\PatientPortalInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PatientPortalInvitationController extends Controller
{
    public function show(string $token, PatientPortalInvitationService $service): View
    {
        return view('patient-portal.auth.invite', ['token' => $token, 'account' => $service->accountForToken($token)]);
    }

    public function accept(AcceptPatientPortalInvitationRequest $request, string $token, PatientPortalInvitationService $service): RedirectResponse
    {
        $service->accept($token, $request->validated(), $request);

        return redirect()->route('patient-portal.login')->with('success', 'Acesso ativado. Entre com seu email e senha.');
    }
}
