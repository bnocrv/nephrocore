<?php

namespace App\Modules\Sus\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusApacStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusApac extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'competency_id', 'apac_number', 'authorization_number', 'procedure_code', 'procedure_name', 'status', 'start_date', 'end_date', 'approved_sessions', 'performed_sessions', 'physician_id', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['status' => SusApacStatus::class, 'start_date' => 'date', 'end_date' => 'date', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(SusCompetency::class, 'competency_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SusApacItem::class, 'apac_id');
    }

    public function physician(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'physician_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isValidOn(mixed $date): bool
    {
        return in_array($this->status, [SusApacStatus::Active, SusApacStatus::PartiallyUsed], true) && $this->start_date->lte($date) && (! $this->end_date || $this->end_date->gte($date)) && ($this->approved_sessions === null || $this->performed_sessions < $this->approved_sessions);
    }
}
