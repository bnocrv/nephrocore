<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\InsuranceBilling\Enums\TissGuideType;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Validation\ValidationException;

class InsuranceBillingGenerationService
{
    public function __construct(private readonly InsuranceBillingGuideService $guides, private readonly InsuranceBillingGuideItemService $items) {}

    public function fromSession(HemodialysisSession $s, User $actor, float $amount = 0)
    {
        if ($s->status !== HemodialysisSessionStatus::Completed->value) {
            throw ValidationException::withMessages(['session' => 'Sessão HD deve estar concluída.']);
        }

        return $this->make($s->patient_id, $s->unit_id, $actor, ['hemodialysis_session_id' => $s->id, 'guide_type' => TissGuideType::SpSadt->value, 'service_date' => $s->ended_at ?? $s->session_date], ['procedure_code' => 'HD-PREPARED', 'procedure_name' => 'Sessão HD preparada', 'unit_amount' => $amount, 'execution_date' => $s->ended_at ?? $s->session_date, 'reference_type' => HemodialysisSession::class, 'reference_id' => $s->id]);
    }

    public function fromAppointment(MedicalAppointment $a, User $actor, float $amount = 0)
    {
        if ($a->status !== MedicalAppointmentStatus::Completed->value) {
            throw ValidationException::withMessages(['appointment' => 'Consulta deve estar concluída.']);
        }

        return $this->make($a->patient_id, $a->unit_id, $actor, ['appointment_id' => $a->id, 'guide_type' => TissGuideType::Consultation->value, 'service_date' => $a->finished_at ?? $a->scheduled_at], ['procedure_code' => 'CONSULTA-PREPARED', 'procedure_name' => 'Consulta preparada', 'unit_amount' => $amount, 'execution_date' => $a->finished_at ?? $a->scheduled_at, 'reference_type' => MedicalAppointment::class, 'reference_id' => $a->id]);
    }

    private function make(int $patient, int $unit, User $actor, array $guide, array $item)
    {
        $link = PatientInsurance::query()->active()->where('patient_id', $patient)->where('unit_id', $unit)->where('is_primary', true)->firstOrFail();
        $g = $this->guides->create($guide + ['patient_id' => $patient, 'insurance_provider_id' => $link->insurance_provider_id, 'insurance_plan_id' => $link->insurance_plan_id], $actor);
        $this->items->add($g, $item, $actor);

        return $g->refresh();
    }
}
