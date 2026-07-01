<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingBatchStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use Illuminate\Validation\ValidationException;

class InsuranceBillingBatchService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor): InsuranceBillingBatch
    {
        $b = InsuranceBillingBatch::query()->create($data + ['unit_id' => session('current_unit_id'), 'batch_number' => $data['batch_number'] ?? 'LOT-'.now()->format('Ym').'-'.random_int(100, 999), 'status' => InsuranceBillingBatchStatus::Draft->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('insurance_billing.batch_created', $b, ['batch_id' => $b->id, 'unit_id' => $b->unit_id]);

        return $b;
    }

    public function validate(InsuranceBillingBatch $b): InsuranceBillingBatch
    {
        foreach ($b->guides as $g) {
            app(InsuranceBillingGuideService::class)->validate($g);
        }$this->totals($b);
        $b->update(['status' => InsuranceBillingBatchStatus::Validated->value]);

        return $b->refresh();
    }

    public function close(InsuranceBillingBatch $b, User $actor): InsuranceBillingBatch
    {
        if ($b->status !== InsuranceBillingBatchStatus::Validated && $b->status !== InsuranceBillingBatchStatus::Generated) {
            throw ValidationException::withMessages(['status' => 'Lote deve estar validado ou gerado.']);
        }$b->update(['status' => InsuranceBillingBatchStatus::Closed->value, 'closed_at' => now(), 'closed_by' => $actor->id]);
        $this->audit->info('insurance_billing.batch_closed', $b, ['batch_id' => $b->id, 'amount' => $b->total_amount, 'unit_id' => $b->unit_id]);

        return $b;
    }

    public function totals(InsuranceBillingBatch $b): void
    {
        $b->forceFill(['total_guides' => $b->guides()->count(), 'total_amount' => $b->guides()->sum('total_amount')])->save();
    }
}
