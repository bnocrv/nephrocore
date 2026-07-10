<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Administration\Enums\HealthcareProfessionalType;
use App\Modules\Administration\Enums\ProfessionalCouncil;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use Illuminate\Validation\ValidationException;

class ProfessionalCapabilityService
{
    public function professionalFor(User $user): ?HealthcareProfessional
    {
        return $user->healthcareProfessional;
    }

    public function validateCouncil(array|HealthcareProfessional $professional): void
    {
        $type = $professional instanceof HealthcareProfessional ? $professional->professional_type : ($professional['professional_type'] ?? null);
        $council = $professional instanceof HealthcareProfessional ? $professional->primary_council : ($professional['primary_council'] ?? null);
        $number = $professional instanceof HealthcareProfessional ? $professional->council_number : ($professional['council_number'] ?? null);
        $expected = match ($type) {
            HealthcareProfessionalType::Physician->value => ProfessionalCouncil::Crm->value,HealthcareProfessionalType::Nurse->value,HealthcareProfessionalType::NursingTechnician->value => ProfessionalCouncil::Coren->value,HealthcareProfessionalType::Nutritionist->value => ProfessionalCouncil::Crn->value,HealthcareProfessionalType::Psychologist->value => ProfessionalCouncil::Crp->value,HealthcareProfessionalType::Physiotherapist->value => ProfessionalCouncil::Crefito->value,HealthcareProfessionalType::SocialWorker->value => ProfessionalCouncil::Cress->value,HealthcareProfessionalType::Pharmacist->value => ProfessionalCouncil::Crf->value,default => null
        };
        if ($expected && ($council !== $expected || blank($number))) {
            throw ValidationException::withMessages(['primary_council' => "Informe conselho {$expected} e número válidos para este tipo profissional."]);
        }
    }

    public function assignment(HealthcareProfessional $professional, int $unitId): ProfessionalUnitAssignment
    {
        $assignment = $professional->unitAssignments()->active()->where('unit_id', $unitId)->first();
        if (! $professional->active || $professional->professional_status !== HealthcareProfessionalStatus::Active->value || ! $assignment) {
            throw ValidationException::withMessages(['professional_id' => 'Profissional sem vínculo ativo com a unidade.']);
        }

        return $assignment;
    }

    public function ensureCanAttend(User|HealthcareProfessional $professional, int $unitId): HealthcareProfessional
    {
        $p = $this->resolve($professional);
        if (! $this->assignment($p, $unitId)->can_attend_patients) {
            throw ValidationException::withMessages(['professional_id' => 'Profissional não está habilitado para atendimento nesta unidade.']);
        }

        return $p;
    }

    public function ensureCanPrescribe(User|HealthcareProfessional $professional, int $unitId): HealthcareProfessional
    {
        $p = $this->resolve($professional);
        $a = $this->assignment($p, $unitId);
        if ($p->professional_type !== HealthcareProfessionalType::Physician->value || ! $a->can_prescribe) {
            throw ValidationException::withMessages(['professional_id' => 'Prescritor sem habilitação ativa nesta unidade.']);
        } $this->validateCouncil($p);

        return $p;
    }

    public function ensureCanSign(User|HealthcareProfessional $professional, int $unitId): HealthcareProfessional
    {
        $p = $this->resolve($professional);
        $a = $this->assignment($p, $unitId);
        if ($p->professional_status === HealthcareProfessionalStatus::Suspended->value || ! $a->can_sign_records) {
            throw ValidationException::withMessages(['professional_id' => 'Profissional não pode assinar registros nesta unidade.']);
        } $this->validateCouncil($p);

        return $p;
    }

    private function resolve(User|HealthcareProfessional $professional): HealthcareProfessional
    {
        $p = $professional instanceof User ? $professional->healthcareProfessional : $professional;
        if (! $p) {
            throw ValidationException::withMessages(['professional_id' => 'Usuário sem perfil profissional vinculado.']);
        }

        return $p;
    }
}
