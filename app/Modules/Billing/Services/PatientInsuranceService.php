<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class PatientInsuranceService
{
    public function __construct(private readonly AuditLogger $auditLogger, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function create(array $data, User $actor): PatientInsurance
    {
        $this->validateDuplicate($data);
        $insurance = PatientInsurance::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        if ($insurance->is_primary) {
            $this->setPrimary($insurance, $actor, audit: false);
        }
        $this->auditLogger->success('insurance.patient_linked', $insurance, $this->meta($insurance));
        $this->timeline->automatic($insurance->patient, [
            'event_type' => 'insurance',
            'category' => 'financial',
            'title' => 'Convênio vinculado',
            'summary' => 'Cobertura assistencial vinculada ao paciente.',
            'severity' => 'info',
            'visibility' => 'normal',
            'metadata' => $this->meta($insurance),
        ], $actor, $insurance);
        $this->notifications->notifyPermission('patient_insurances.view', [
            'title' => 'Convênio vinculado',
            'message' => "Um convênio foi vinculado ao paciente {$insurance->patient?->display_name}.",
            'category' => 'billing',
            'severity' => 'info',
            'unit_id' => $insurance->unit_id,
            'metadata' => $this->meta($insurance),
            'action_url' => route('billing.patient-insurances.show', $insurance),
            'action_label' => 'Ver vínculo',
        ]);

        return $insurance->refresh();
    }

    public function update(PatientInsurance $insurance, array $data, User $actor): PatientInsurance
    {
        $old = $insurance->only(array_keys($data));
        $insurance->fill($data + ['updated_by' => $actor->id])->save();
        if ($insurance->is_primary) {
            $this->setPrimary($insurance, $actor, audit: false);
        }
        $this->auditLogger->forModel($insurance, 'insurance.patient_link_updated', $old, $insurance->fresh()->only(array_keys($old)));
        $this->timeline->automatic($insurance->patient, [
            'event_type' => 'insurance',
            'category' => 'financial',
            'title' => 'Convênio atualizado',
            'summary' => 'Dados de cobertura foram alterados.',
            'severity' => 'info',
            'visibility' => 'normal',
            'metadata' => $this->meta($insurance) + ['changed_fields' => array_keys($old)],
        ], $actor, $insurance->refresh());

        return $insurance->refresh();
    }

    public function setPrimary(PatientInsurance $insurance, User $actor, bool $audit = true): PatientInsurance
    {
        PatientInsurance::query()->where('patient_id', $insurance->patient_id)->whereKeyNot($insurance->id)->update(['is_primary' => false]);
        $insurance->forceFill(['is_primary' => true, 'active' => true, 'status' => 'active', 'updated_by' => $actor->id])->save();
        if ($audit) {
            $this->auditLogger->success('insurance.primary_changed', $insurance, $this->meta($insurance));
            $this->timeline->automatic($insurance->patient, [
                'event_type' => 'insurance',
                'category' => 'financial',
                'title' => 'Convênio principal alterado',
                'summary' => 'Cobertura principal do paciente foi atualizada.',
                'severity' => 'warning',
                'visibility' => 'normal',
                'is_important' => true,
                'metadata' => $this->meta($insurance),
            ], $actor, $insurance);
        }

        return $insurance->refresh();
    }

    public function setActive(PatientInsurance $insurance, bool $active, User $actor): PatientInsurance
    {
        $insurance->forceFill(['active' => $active, 'status' => $active ? 'active' : 'inactive', 'is_primary' => $active ? $insurance->is_primary : false, 'updated_by' => $actor->id])->save();
        $this->auditLogger->success($active ? 'insurance.patient_link_activated' : 'insurance.patient_link_deactivated', $insurance, $this->meta($insurance));

        return $insurance->refresh();
    }

    public function validateDuplicate(array $data, ?PatientInsurance $ignore = null): void
    {
        $exists = PatientInsurance::query()
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->where('patient_id', $data['patient_id'])
            ->where('insurance_provider_id', $data['insurance_provider_id'])
            ->where('membership_number', $data['membership_number'])
            ->where('active', true)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['membership_number' => 'Este vínculo ativo já existe para o paciente.']);
        }
    }

    private function meta(PatientInsurance $insurance): array
    {
        return ['patient_id' => $insurance->patient_id, 'provider_id' => $insurance->insurance_provider_id, 'plan_id' => $insurance->insurance_plan_id, 'unit_id' => $insurance->unit_id];
    }
}
