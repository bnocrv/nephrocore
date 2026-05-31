<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\PatientContactRelationshipType;
use App\Modules\Clinical\Enums\PatientContactType;
use App\Modules\Clinical\Enums\PreferredContactMethod;
use App\Modules\Clinical\Http\Requests\SetPrimaryPatientContactRequest;
use App\Modules\Clinical\Http\Requests\StorePatientContactRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientContactRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use App\Modules\Clinical\Services\PatientContactSearchService;
use App\Modules\Clinical\Services\PatientContactService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatientContactController extends Controller
{
    public function index(Request $request, Patient $patient, PatientContactSearchService $search): View
    {
        $this->authorize('viewAny', [PatientContact::class, $patient]);

        return view('pages.clinical.patients.contacts.index', [
            'patient' => $patient->load('unit'),
            'contacts' => $search->search($patient, $request->all()),
            'metrics' => $search->metrics($patient),
            'relationships' => PatientContactRelationshipType::cases(),
            'types' => PatientContactType::cases(),
            'filters' => $request->only(['search', 'contact_type', 'relationship_type', 'status', 'responsibility', 'authorization']),
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientContact::class, $patient]);

        return view('pages.clinical.patients.contacts.create', $this->formData($patient, new PatientContact()));
    }

    public function store(StorePatientContactRequest $request, Patient $patient, PatientContactService $contacts): RedirectResponse
    {
        $this->authorize('create', [PatientContact::class, $patient]);
        $contact = $contacts->create($patient, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.contacts.show', [$patient, $contact])->with('success', 'Contato cadastrado com rastreabilidade LGPD.');
    }

    public function show(Request $request, Patient $patient, PatientContact $contact, AuditLogger $auditLogger): View
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('view', $contact);

        if ($contact->sensitive_notes && Gate::allows('viewSensitiveNotes', $contact)) {
            $auditLogger->warning('patient_contacts.sensitive_notes_viewed', $contact, $this->meta($contact), $request);
        }

        return view('pages.clinical.patients.contacts.show', [
            'patient' => $patient,
            'contact' => $contact->load('createdBy', 'updatedBy'),
        ]);
    }

    public function edit(Patient $patient, PatientContact $contact): View
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('update', $contact);

        return view('pages.clinical.patients.contacts.edit', $this->formData($patient, $contact));
    }

    public function update(UpdatePatientContactRequest $request, Patient $patient, PatientContact $contact, PatientContactService $contacts): RedirectResponse
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('update', $contact);
        $contacts->update($contact, $this->validated($request, $contact), $request->user(), $request);

        return redirect()->route('clinical.patients.contacts.show', [$patient, $contact])->with('success', 'Contato atualizado.');
    }

    public function activate(Request $request, Patient $patient, PatientContact $contact, PatientContactService $contacts): RedirectResponse
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('activate', $contact);
        $contacts->activate($contact, $request->user(), $request);

        return back()->with('success', 'Contato ativado.');
    }

    public function deactivate(Request $request, Patient $patient, PatientContact $contact, PatientContactService $contacts): RedirectResponse
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('deactivate', $contact);
        $contacts->deactivate($contact, $request->user(), $request);

        return back()->with('warning', 'Contato desativado.');
    }

    public function setPrimary(SetPrimaryPatientContactRequest $request, Patient $patient, PatientContact $contact, PatientContactService $contacts): RedirectResponse
    {
        $this->assertPatientContact($patient, $contact);
        $this->authorize('setPrimary', $contact);
        $contacts->setPrimary($contact, $request->user(), $request);

        return back()->with('success', 'Contato principal atualizado.');
    }

    private function formData(Patient $patient, PatientContact $contact): array
    {
        return [
            'patient' => $patient,
            'contact' => $contact,
            'relationships' => PatientContactRelationshipType::cases(),
            'types' => PatientContactType::cases(),
            'methods' => PreferredContactMethod::cases(),
        ];
    }

    private function validated(StorePatientContactRequest $request, ?PatientContact $contact = null): array
    {
        $data = $request->validated();

        if (! $request->user()?->hasPermission('patient_contacts.manage_authorizations')) {
            unset(
                $data['can_receive_clinical_info'],
                $data['can_receive_financial_info'],
                $data['can_pickup_documents'],
                $data['can_authorize_procedures']
            );
        }

        if (! $request->user()?->hasPermission('patient_contacts.view_sensitive_notes')) {
            unset($data['sensitive_notes']);
        }

        foreach (['phone', 'mobile_phone', 'whatsapp_phone', 'document', 'zipcode'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = preg_replace('/[^\dA-Za-z@.+ -]+/', '', (string) $data[$field]);
            }
        }

        return $data;
    }

    private function assertPatientContact(Patient $patient, PatientContact $contact): void
    {
        abort_unless((int) $contact->patient_id === (int) $patient->id, 404);
    }

    private function meta(PatientContact $contact): array
    {
        return [
            'patient_id' => $contact->patient_id,
            'contact_id' => $contact->id,
            'unit_id' => $contact->unit_id,
            'relationship_type' => $contact->relationship_type,
            'contact_type' => $contact->contact_type,
        ];
    }
}
