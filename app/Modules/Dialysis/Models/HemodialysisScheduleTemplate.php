<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisScheduleTemplate extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'dialysis_prescription_id', 'vascular_access_id', 'status', 'recurrence_type', 'weekdays', 'valid_from', 'valid_until', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'valid_from' => 'date', 'valid_until' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(DialysisPrescription::class, 'dialysis_prescription_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(HemodialysisScheduleSlot::class, 'template_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(HemodialysisScheduleOccurrence::class, 'template_id');
    }
}
