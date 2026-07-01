<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Enums\NursingSAEStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingSAERecord extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $table = 'nursing_sae_records';

    protected $fillable = ['uuid', 'patient_id', 'session_id', 'unit_id', 'status', 'opened_by', 'closed_by', 'opened_at', 'closed_at'];

    protected $appends = ['display_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $record) => $record->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [NursingSAEStatus::Open->value, NursingSAEStatus::Pending->value]);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function history(): HasOne
    {
        return $this->hasOne(NursingHistory::class, 'sae_record_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(NursingDiagnosis::class, 'sae_record_id');
    }

    public function carePlans(): HasMany
    {
        return $this->hasMany(NursingCarePlan::class, 'sae_record_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(NursingPrescription::class, 'sae_record_id');
    }

    public function evolutions(): HasMany
    {
        return $this->hasMany(NursingEvolution::class, 'sae_record_id');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(NursingRiskAssessment::class, 'sae_record_id');
    }

    public function latestEvolution(): HasOne
    {
        return $this->hasOne(NursingEvolution::class, 'sae_record_id')->latestOfMany('recorded_at');
    }

    public function highRisks(): HasMany
    {
        return $this->riskAssessments()->whereIn('classification', ['high', 'critical']);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => NursingSAEStatus::tryFrom((string) $this->status)?->label() ?? 'SAE');
    }
}
