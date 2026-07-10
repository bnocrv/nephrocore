<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Services\PatientPortalPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientPortalPreferenceController extends Controller
{
    public function index(PatientPortalPreferenceService $preferences): View
    {
        $account = auth('patient')->user();

        return view('patient-portal.preferences', [
            'account' => $account,
            'preferences' => $preferences->preferences($account),
        ]);
    }

    public function update(Request $request, PatientPortalPreferenceService $preferences): RedirectResponse
    {
        $data = $request->validate([
            'email_notifications' => ['nullable', 'boolean'],
            'sms_notifications' => ['nullable', 'boolean'],
            'whatsapp_notifications' => ['nullable', 'boolean'],
            'share_documents_with_contacts' => ['nullable', 'boolean'],
            'allow_satisfaction_surveys' => ['nullable', 'boolean'],
            'data_correction_requested' => ['nullable', 'boolean'],
            'data_export_requested' => ['nullable', 'boolean'],
            'restriction_request_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $preferences->update(auth('patient')->user(), $data, $request);

        return back()->with('success', 'Preferências de privacidade atualizadas.');
    }
}
