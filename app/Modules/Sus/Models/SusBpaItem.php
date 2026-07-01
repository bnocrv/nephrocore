<?php

namespace App\Modules\Sus\Models;

use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusApacItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusBpaItem extends Model
{
    use Auditable,SoftDeletes;

    protected $fillable = ['uuid', 'bpa_id', 'patient_id', 'procedure_code', 'procedure_name', 'quantity', 'amount', 'performed_at', 'professional_id', 'status', 'metadata'];

    protected function casts(): array
    {
        return ['performed_at' => 'datetime', 'amount' => 'decimal:2', 'status' => SusApacItemStatus::class, 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function bpa(): BelongsTo
    {
        return $this->belongsTo(SusBpa::class, 'bpa_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }
}
