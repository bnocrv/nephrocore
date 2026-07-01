<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisRiskLevel;
use App\Modules\Dialysis\Enums\DialysisTrendDirection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PatientDialysisTrend extends Model
{
    use BelongsToUnit;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'period_type', 'period_start', 'period_end', 'sessions_count', 'sessions_adequate', 'sessions_inadequate', 'sessions_borderline',
        'ktv_avg', 'ktv_min', 'ktv_max', 'ktv_trend', 'urr_avg', 'urr_trend', 'uf_achievement_avg', 'adequacy_score_avg', 'adequacy_trend',
        'risk_level', 'clinical_alert', 'clinical_alert_reason', 'calculated_at',
    ];

    protected $appends = ['period_label', 'display_risk', 'display_trend'];

    protected static function booted(): void
    {
        static::creating(fn (self $trend) => $trend->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'calculated_at' => 'datetime',
            'clinical_alert' => 'boolean',
            'ktv_avg' => 'decimal:3',
            'ktv_min' => 'decimal:3',
            'ktv_max' => 'decimal:3',
            'urr_avg' => 'decimal:2',
            'uf_achievement_avg' => 'decimal:2',
            'adequacy_score_avg' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function periodLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->period_type) {
            'last_3_sessions' => 'Últimas 3 sessões',
            'last_6_sessions' => 'Últimas 6 sessões',
            'last_month' => 'Último mês',
            'last_3_months' => 'Últimos 3 meses',
            'last_6_months' => 'Últimos 6 meses',
            default => 'Período',
        });
    }

    public function displayRisk(): Attribute
    {
        return Attribute::get(fn (): string => DialysisRiskLevel::tryFrom((string) $this->risk_level)?->label() ?? 'Risco');
    }

    public function displayTrend(): Attribute
    {
        return Attribute::get(fn (): string => DialysisTrendDirection::tryFrom((string) $this->adequacy_trend)?->label() ?? 'Tendência');
    }
}
