<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use Illuminate\Validation\ValidationException;

class InsuranceBillingGuideService
{
    public function __construct(private readonly InsuranceBillingValidationService $validation, private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor): InsuranceBillingGuide
    {
        $g = InsuranceBillingGuide::query()->create($data + ['unit_id' => session('current_unit_id'), 'guide_number' => $data['guide_number'] ?? 'GUIA-'.now()->format('YmdHis').'-'.random_int(100, 999), 'status' => InsuranceBillingGuideStatus::Draft->value, 'issued_at' => now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('insurance_billing.guide_created', $g, $this->meta($g));

        return $g;
    }

    public function validate(InsuranceBillingGuide $g): InsuranceBillingGuide
    {
        $errors = $this->validation->guide($g);
        $g->forceFill(['validation_errors' => $errors ?: null, 'status' => $errors ? InsuranceBillingGuideStatus::Draft->value : InsuranceBillingGuideStatus::ReadyToBill->value])->save();
        if ($errors) {
            throw ValidationException::withMessages(['guide' => implode(' ', $errors)]);
        }$g->items()->update(['status' => 'validated']);

        return $g->refresh();
    }

    private function meta($g): array
    {
        return ['guide_id' => $g->id, 'patient_id' => $g->patient_id, 'insurance_provider_id' => $g->insurance_provider_id, 'amount' => $g->total_amount, 'unit_id' => $g->unit_id];
    }
}
