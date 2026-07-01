<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientClinicalCondition extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'condition_type', 'name', 'cid10_code', 'cid10_description',
        'status', 'severity', 'is_chronic', 'is_contagious', 'requires_isolation', 'requires_alert',
        'diagnosed_at', 'started_at', 'resolved_at', 'last_reviewed_at', 'controlled', 'under_treatment',
        'treatment_notes', 'restrictions', 'contraindications', 'precautions', 'clinical_notes',
        'metadata', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_name', 'human_severity', 'human_status', 'risk_badge', 'alert_summary'];

    protected static function booted(): void
    {
        static::creating(fn (self $condition) => $condition->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'is_chronic' => 'boolean',
            'is_contagious' => 'boolean',
            'requires_isolation' => 'boolean',
            'requires_alert' => 'boolean',
            'diagnosed_at' => 'date',
            'started_at' => 'date',
            'resolved_at' => 'date',
            'last_reviewed_at' => 'datetime',
            'controlled' => 'boolean',
            'under_treatment' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [ClinicalConditionStatus::Resolved->value, ClinicalConditionStatus::Inactive->value]);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', ClinicalConditionSeverity::Critical->value);
    }

    public function scopeChronic(Builder $query): Builder
    {
        return $query->where('is_chronic', true);
    }

    public function scopeRequiringAlert(Builder $query): Builder
    {
        return $query->where('requires_alert', true);
    }

    public function scopeRequiringIsolation(Builder $query): Builder
    {
        return $query->where('requires_isolation', true);
    }

    public function scopeSevere(Builder $query): Builder
    {
        return $query->whereIn('severity', [ClinicalConditionSeverity::Severe->value, ClinicalConditionSeverity::Critical->value]);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->name ?: (ClinicalConditionType::tryFrom((string) $this->condition_type)?->label() ?? 'Condição clínica'));
    }

    public function humanSeverity(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalConditionSeverity::tryFrom((string) $this->severity)?->label() ?? 'Não definida');
    }

    public function humanStatus(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalConditionStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido');
    }

    public function riskBadge(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->requires_isolation => 'Isolamento',
            $this->severity === ClinicalConditionSeverity::Critical->value => 'Crítico',
            $this->severity === ClinicalConditionSeverity::Severe->value => 'Grave',
            $this->requires_alert => 'Alerta',
            $this->is_chronic => 'Crônico',
            default => 'Monitoramento',
        });
    }

    public function alertSummary(): Attribute
    {
        return Attribute::get(function (): string {
            $items = [];
            if ($this->requires_isolation) {
                $items[] = 'isolamento';
            }
            if ($this->is_contagious) {
                $items[] = 'contagiosa';
            }
            if ($this->requires_alert) {
                $items[] = 'alerta ativo';
            }
            if ($this->is_chronic) {
                $items[] = 'crônica';
            }

            return $items ? ucfirst(implode(', ', $items)) : $this->human_status;
        });
    }

    public function typeLabel(): string
    {
        return ClinicalConditionType::tryFrom((string) $this->condition_type)?->label() ?? 'Outra';
    }
}
