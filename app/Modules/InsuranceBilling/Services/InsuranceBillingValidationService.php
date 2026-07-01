<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;

class InsuranceBillingValidationService
{
    public function guide(InsuranceBillingGuide $g): array
    {
        $errors = [];
        if (! $g->patient_id) {
            $errors[] = 'Paciente obrigatório.';
        }if (! $g->provider?->active) {
            $errors[] = 'Convênio inativo.';
        }if ($g->plan && ! $g->plan->active) {
            $errors[] = 'Plano inativo.';
        }$link = PatientInsurance::query()->active()->where('patient_id', $g->patient_id)->where('insurance_provider_id', $g->insurance_provider_id)->when($g->insurance_plan_id, fn ($q) => $q->where('insurance_plan_id', $g->insurance_plan_id))->first();
        if (! $link || $link->is_expired) {
            $errors[] = 'Elegibilidade preparada inválida ou vencida.';
        }if (($g->plan?->requires_authorization || $g->provider?->supports_authorization) && blank($link?->authorization_code) && blank($g->authorization_id)) {
            $errors[] = 'Autorização obrigatória ausente.';
        }if (! $g->items()->exists()) {
            $errors[] = 'Guia sem procedimento.';
        }if ($g->hemodialysis_session_id && $g->hemodialysisSession?->status !== HemodialysisSessionStatus::Completed->value) {
            $errors[] = 'Sessão HD não concluída.';
        }if ($g->appointment_id && $g->appointment?->status !== MedicalAppointmentStatus::Completed->value) {
            $errors[] = 'Consulta não concluída.';
        }
        if (blank($g->guide_number)) {
            $errors[] = 'Número da guia obrigatório.';
        }
        if (! $g->service_date && ! $g->issued_at && ! $g->items->contains(fn ($item): bool => $item->execution_date !== null) && ! $g->hemodialysis_session_id && ! $g->appointment_id) {
            $errors[] = 'Data de atendimento obrigatória.';
        }
        foreach ($g->items as $item) {
            if (blank($item->procedure_code)) {
                $errors[] = 'Item sem código TUSS/procedimento.';
            }
            if ((float) $item->quantity <= 0) {
                $errors[] = 'Item com quantidade inválida.';
            }
            if ((float) $item->total_amount < 0) {
                $errors[] = 'Item com valor negativo.';
            }
        }

        return array_values(array_unique($errors));
    }
}
