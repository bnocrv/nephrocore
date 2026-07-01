<?php

namespace App\Modules\NursingSAE\NIC\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Enums\NursingInterventionCheckStatus;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Models\NicActivity;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Illuminate\Validation\ValidationException;

class NicPrescriptionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function createFromNic(NursingSAERecord $record, NicIntervention $intervention, array $data, User $user): NursingPrescription
    {
        $activities = $this->validActivities($intervention, $data['selected_activities'] ?? []);
        if ($activities->isEmpty()) {
            throw ValidationException::withMessages(['selected_activities' => 'Selecione ao menos uma atividade NIC válida.']);
        }
        $prescription = $record->prescriptions()->create(['care_plan_id' => $data['care_plan_id'] ?? null, 'intervention' => $intervention->title, 'frequency' => $data['prescribed_frequency'], 'instructions' => $data['instructions'] ?? $intervention->definition, 'starts_at' => $data['starts_at'] ?? now(), 'ends_at' => $data['ends_at'] ?? null, 'status' => $data['status'] ?? 'active', 'prescribed_by' => $user->id]);
        $this->link($prescription, $intervention, $activities->pluck('id')->all(), $data, $user);
        $this->generateChecklist($prescription, $activities, $data, $user);
        $this->audit->success('nursing_sae.nic_prescription_created', $prescription, ['record_id' => $record->id, 'nic_intervention_id' => $intervention->id]);

        return $prescription->load(['nicLink.intervention', 'checks']);
    }

    public function link(NursingPrescription $prescription, NicIntervention $intervention, array $activityIds, array $data, User $user)
    {
        $activities = $this->validActivities($intervention, $activityIds);
        if ($activities->isEmpty()) {
            throw ValidationException::withMessages(['selected_activities' => 'Atividades NIC inválidas para a intervenção selecionada.']);
        }
        $link = $prescription->nicLink()->updateOrCreate(['nursing_prescription_id' => $prescription->id], ['nic_intervention_id' => $intervention->id, 'selected_activities_json' => $activities->pluck('id')->values()->all(), 'prescribed_frequency' => $data['prescribed_frequency'] ?? $prescription->frequency, 'prescribed_shift' => $data['prescribed_shift'] ?? null, 'linked_by' => $user->id, 'linked_at' => now()]);
        $this->audit->success('nursing_sae.nic_link_created', $link, ['prescription_id' => $prescription->id, 'nic_intervention_id' => $intervention->id]);

        return $link->load('intervention.activities');
    }

    public function unlink(NursingPrescription $prescription, User $user): array
    {
        $link = $prescription->nicLink;
        if ($link) {
            $this->audit->success('nursing_sae.nic_link_removed', $prescription, ['nic_intervention_id' => $link->nic_intervention_id, 'user_id' => $user->id]);
            $link->delete();
        }

        return ['removed' => true];
    }

    public function generateChecklist(NursingPrescription $prescription, $activities, array $data, User $user): int
    {
        $count = 0;
        foreach ($activities as $activity) {
            if (! $activity->requires_check) {
                continue;
            } $prescription->checks()->create(['nic_activity_id' => $activity->id, 'activity_description' => $activity->description, 'frequency' => $data['prescribed_frequency'] ?? $activity->default_frequency, 'shift' => $data['prescribed_shift'] ?? $activity->default_shift, 'assigned_to' => $data['assigned_to'] ?? $user->id, 'scheduled_at' => $data['scheduled_at'] ?? now(), 'checked_by' => $user->id, 'checked_at' => now(), 'status' => NursingInterventionCheckStatus::Pending->value, 'notes' => null]);
            $count++;
        }
        if ($count > 0) {
            $this->audit->success('nursing_sae.nic_checklist_generated', $prescription, ['items' => $count]);
        }

        return $count;
    }

    private function validActivities(NicIntervention $intervention, array $activityIds)
    {
        return NicActivity::query()->where('intervention_id', $intervention->id)->where('active', true)->whereIn('id', $activityIds)->get();
    }
}
