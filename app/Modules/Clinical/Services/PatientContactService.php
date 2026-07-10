<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\PatientContactType;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientContactService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientContact
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientContact {
            $data = $this->normalizeResponsibilities($data);
            $data['unit_id'] = $patient->unit_id;
            $data['patient_id'] = $patient->id;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;
            if ($data['is_primary'] ?? false) {
                $this->clearPrimary($patient);
            }
            $contact = PatientContact::query()->create($data);
            $this->audit('patient_contacts.created', $contact, [], $this->safe($contact), $request);
            $this->timelineEvent($patient, $contact, 'Contato cadastrado', 'administrative', 'info', $actor, $request);
            $this->timelineForImportantFlags($contact, [], $actor, $request);

            return $contact->refresh();
        });
    }

    public function update(PatientContact $contact, array $data, User $actor, ?Request $request = null): PatientContact
    {
        return DB::transaction(function () use ($contact, $data, $actor, $request): PatientContact {
            $provided = array_flip(array_keys($data));
            $data = $this->normalizeResponsibilities($data);
            foreach (['contact_allowed', 'active'] as $defaultedField) {
                if (! array_key_exists($defaultedField, $provided)) {
                    unset($data[$defaultedField]);
                }
            }
            $old = $contact->only(array_keys($data));
            if (($data['is_primary'] ?? false) && ! $contact->is_primary) {
                $this->clearPrimary($contact->patient);
            }
            $contact->fill($data + ['updated_by' => $actor->id])->save();
            $this->audit('patient_contacts.updated', $contact, $old, $this->safe($contact), $request);
            $this->timelineEvent($contact->patient, $contact, 'Contato atualizado', 'administrative', 'info', $actor, $request);
            $this->timelineForImportantFlags($contact, $old, $actor, $request);
            $this->notifyAuthorizationChanges($contact, $old);

            return $contact->refresh();
        });
    }

    public function activate(PatientContact $contact, User $actor, ?Request $request = null): PatientContact
    {
        $contact->forceFill(['active' => true, 'updated_by' => $actor->id])->save();
        $this->audit('patient_contacts.activated', $contact, [], $this->safe($contact), $request);

        return $contact->refresh();
    }

    public function deactivate(PatientContact $contact, User $actor, ?Request $request = null): PatientContact
    {
        $wasEmergency = $contact->is_emergency_contact;
        $contact->forceFill(['active' => false, 'is_primary' => false, 'updated_by' => $actor->id])->save();
        $this->audit('patient_contacts.deactivated', $contact, [], $this->safe($contact), $request);
        $this->timelineEvent($contact->patient, $contact, 'Contato desativado', 'administrative', 'warning', $actor, $request);

        if ($wasEmergency) {
            $this->notifications->notifyPermission('patient_contacts.view', [
                'title' => 'Contato de emergência desativado',
                'message' => "Contato {$contact->display_name} foi desativado.",
                'category' => 'clinical',
                'severity' => 'warning',
                'unit_id' => $contact->unit_id,
                'metadata' => $this->meta($contact),
                'action_url' => route('clinical.patients.contacts.show', [$contact->patient_id, $contact]),
                'action_label' => 'Ver contato',
            ]);
        }

        return $contact->refresh();
    }

    public function setPrimary(PatientContact $contact, User $actor, ?Request $request = null): PatientContact
    {
        abort_unless($contact->active, 422, 'Contato inativo não pode ser principal.');
        $this->clearPrimary($contact->patient);
        $contact->forceFill(['is_primary' => true, 'updated_by' => $actor->id])->save();
        $this->audit('patient_contacts.primary_changed', $contact, [], $this->safe($contact), $request);
        $this->timelineEvent($contact->patient, $contact, 'Contato principal alterado', 'administrative', 'warning', $actor, $request, true);
        $this->notifications->notifyPermission('patient_contacts.view', [
            'title' => 'Contato principal alterado',
            'message' => "{$contact->display_name} agora é o contato principal.",
            'category' => 'clinical',
            'severity' => 'warning',
            'unit_id' => $contact->unit_id,
            'metadata' => $this->meta($contact),
            'action_url' => route('clinical.patients.contacts.show', [$contact->patient_id, $contact]),
            'action_label' => 'Ver contato',
        ]);

        return $contact->refresh();
    }

    private function clearPrimary(Patient $patient): void
    {
        PatientContact::query()->where('patient_id', $patient->id)->where('active', true)->update(['is_primary' => false]);
    }

    private function normalizeResponsibilities(array $data): array
    {
        if (($data['contact_type'] ?? null) === PatientContactType::LegalResponsible->value) {
            $data['is_legal_responsible'] = true;
        }

        if (($data['contact_type'] ?? null) === PatientContactType::FinancialResponsible->value) {
            $data['is_financial_responsible'] = true;
        }

        foreach (['is_primary', 'is_emergency_contact', 'is_legal_responsible', 'is_financial_responsible', 'is_caregiver', 'is_authorized_companion', 'can_receive_clinical_info', 'can_receive_financial_info', 'can_pickup_documents', 'can_authorize_procedures'] as $field) {
            $data[$field] = (bool) ($data[$field] ?? false);
        }
        $data['contact_allowed'] = array_key_exists('contact_allowed', $data) ? (bool) $data['contact_allowed'] : true;
        $data['active'] = array_key_exists('active', $data) ? (bool) $data['active'] : true;

        return $data;
    }

    private function timelineEvent(Patient $patient, PatientContact $contact, string $title, string $category, string $severity, User $actor, ?Request $request, bool $important = false): void
    {
        $this->timeline->automatic($patient, [
            'event_type' => 'administrative',
            'category' => $category,
            'title' => $title,
            'summary' => "{$contact->display_name} ({$contact->relationshipLabel()})",
            'severity' => $severity,
            'visibility' => 'restricted',
            'is_important' => $important || $contact->is_legal_responsible || $contact->is_financial_responsible,
            'metadata' => $this->meta($contact),
        ], $actor, $contact, $request);
    }

    private function notifyAuthorizationChanges(PatientContact $contact, array $old): void
    {
        $critical = ['can_receive_clinical_info', 'can_receive_financial_info', 'can_pickup_documents', 'can_authorize_procedures', 'is_legal_responsible', 'is_financial_responsible'];
        if (collect($critical)->contains(fn (string $field): bool => array_key_exists($field, $old) && (bool) $old[$field] !== (bool) $contact->{$field})) {
            $this->notifications->notifyPermission('patient_contacts.view', [
                'title' => 'Autorização de contato alterada',
                'message' => "Autorizações de {$contact->display_name} foram atualizadas.",
                'category' => 'clinical',
                'severity' => 'warning',
                'unit_id' => $contact->unit_id,
                'metadata' => $this->meta($contact),
                'action_url' => route('clinical.patients.contacts.show', [$contact->patient_id, $contact]),
                'action_label' => 'Ver contato',
            ]);
        }
    }

    private function timelineForImportantFlags(PatientContact $contact, array $old, User $actor, ?Request $request): void
    {
        $definitions = [
            'is_legal_responsible' => 'Responsável legal definido',
            'is_financial_responsible' => 'Responsável financeiro definido',
        ];

        foreach ($definitions as $field => $title) {
            if ($contact->{$field} && (! array_key_exists($field, $old) || ! (bool) $old[$field])) {
                $this->timelineEvent($contact->patient, $contact, $title, 'administrative', 'warning', $actor, $request, true);
            }
        }

        $authorizations = ['can_receive_clinical_info', 'can_receive_financial_info', 'can_pickup_documents', 'can_authorize_procedures'];
        if (collect($authorizations)->contains(fn (string $field): bool => array_key_exists($field, $old) && (bool) $old[$field] !== (bool) $contact->{$field})) {
            $this->timelineEvent($contact->patient, $contact, 'Autorização de contato alterada', 'compliance', 'warning', $actor, $request, true);
        }
    }

    private function audit(string $event, PatientContact $contact, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $contact, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($contact), 'request' => $request]);
    }

    private function meta(PatientContact $contact): array
    {
        return ['patient_id' => $contact->patient_id, 'contact_id' => $contact->id, 'unit_id' => $contact->unit_id, 'relationship_type' => $contact->relationship_type, 'contact_type' => $contact->contact_type];
    }

    private function safe(PatientContact $contact): array
    {
        return $contact->only(['full_name', 'relationship_type', 'contact_type', 'is_primary', 'is_emergency_contact', 'is_legal_responsible', 'is_financial_responsible', 'active']);
    }
}
