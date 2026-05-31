<?php

namespace App\Models\Finance;

use App\Models\Base\HealthInsuranceProvider;
use App\Models\Base\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillingGuide extends Model
{
    use SoftDeletes;

    protected $fillable = ['patient_id', 'health_insurance_provider_id', 'guide_number', 'issued_at', 'status', 'total_amount'];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'total_amount' => 'decimal:2'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function healthInsuranceProvider(): BelongsTo
    {
        return $this->belongsTo(HealthInsuranceProvider::class);
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }
}
