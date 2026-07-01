<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalType;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class ProfessionalUnitAssignmentService
{
    public function __construct(private readonly ProfessionalCapabilityService $capabilities, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(HealthcareProfessional $p, array $data, User $actor): ProfessionalUnitAssignment
    {
        $this->validate($p, $data);
        $a = $p->unitAssignments()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->success('healthcare_professionals.assignment_created', $a, $this->meta($a));
        $this->notifyExpiring($a);

        return $a;
    }

    public function update(ProfessionalUnitAssignment $a, array $data, User $actor): ProfessionalUnitAssignment
    {
        $this->validate($a->professional, $data + $a->toArray());
        $a->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->success('healthcare_professionals.assignment_updated', $a, $this->meta($a));
        $this->notifyExpiring($a);

        return $a->refresh();
    }

    private function validate(HealthcareProfessional $p, array $d): void
    {
        if (($d['can_prescribe'] ?? false) && $p->professional_type !== HealthcareProfessionalType::Physician->value) {
            throw ValidationException::withMessages(['can_prescribe' => 'Somente médicos podem receber permissão de prescrição.']);
        }if (($d['can_prescribe'] ?? false) || ($d['can_sign_records'] ?? false)) {
            $this->capabilities->validateCouncil($p);
        }
    }

    private function meta(ProfessionalUnitAssignment $a): array
    {
        return ['professional_id' => $a->professional_id, 'unit_id' => $a->unit_id, 'can_prescribe' => $a->can_prescribe, 'can_sign_records' => $a->can_sign_records, 'can_attend_patients' => $a->can_attend_patients];
    }

    private function notifyExpiring(ProfessionalUnitAssignment $a): void
    {
        if ($a->ends_at && $a->ends_at->between(now(), now()->addDays(30))) {
            $this->notifications->notifyPermission('healthcare_professionals.manage_assignments', ['title' => 'Vínculo profissional vencendo', 'message' => $a->professional->full_name, 'category' => 'administration', 'severity' => 'warning', 'unit_id' => $a->unit_id, 'metadata' => $this->meta($a) + ['ends_at' => $a->ends_at->toIso8601String()]]);
        }
    }
}
