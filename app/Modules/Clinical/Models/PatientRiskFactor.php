<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientRiskFactor extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'risk_factor_type', 'title', 'description', 'severity',
        'active', 'identified_at', 'resolved_at', 'recommendations', 'notes', 'metadata',
        'created_by', 'updated_by',
    ];

    protected $appends = ['display_name', 'human_severity', 'human_status', 'risk_badge', 'alert_summary'];

    protected static function booted(): void
    {
        static::creating(fn (self $riskFactor) => $riskFactor->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'identified_at' => 'date',
            'resolved_at' => 'date',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', RiskSeverity::Critical->value);
    }

    public function scopeRequiringAlert(Builder $query): Builder
    {
        return $query->whereIn('severity', [RiskSeverity::High->value, RiskSeverity::Critical->value]);
    }

    public function scopeSevere(Builder $query): Builder
    {
        return $query->whereIn('severity', [RiskSeverity::High->value, RiskSeverity::Critical->value]);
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
        return Attribute::get(fn (): string => $this->title ?: (RiskFactorType::tryFrom((string) $this->risk_factor_type)?->label() ?? 'Fator de risco'));
    }

    public function humanSeverity(): Attribute
    {
        return Attribute::get(fn (): string => RiskSeverity::tryFrom((string) $this->severity)?->label() ?? 'Não definida');
    }

    public function humanStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->active ? 'Ativo' : 'Resolvido/Inativo');
    }

    public function riskBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->severity) {
            RiskSeverity::Critical->value => 'Crítico',
            RiskSeverity::High->value => 'Alto',
            RiskSeverity::Moderate->value => 'Moderado',
            default => 'Baixo',
        });
    }

    public function alertSummary(): Attribute
    {
        return Attribute::get(fn (): string => in_array($this->severity, [RiskSeverity::High->value, RiskSeverity::Critical->value], true)
            ? 'Risco elevado em acompanhamento'
            : 'Risco monitorado');
    }

    public function typeLabel(): string
    {
        return RiskFactorType::tryFrom((string) $this->risk_factor_type)?->label() ?? 'Outro';
    }
}
