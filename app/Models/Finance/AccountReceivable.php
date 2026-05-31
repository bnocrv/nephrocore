<?php

namespace App\Models\Finance;

use App\Models\Base\HealthInsuranceProvider;
use App\Models\Base\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountReceivable extends Model
{
    use SoftDeletes;

    protected $table = 'accounts_receivable';

    protected $fillable = ['patient_id', 'health_insurance_provider_id', 'billing_id', 'description', 'amount', 'due_date', 'received_at', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_date' => 'date', 'received_at' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function healthInsuranceProvider(): BelongsTo
    {
        return $this->belongsTo(HealthInsuranceProvider::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
