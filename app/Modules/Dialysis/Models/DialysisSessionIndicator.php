<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Enums\IndicatorCalculationTrigger;
use App\Modules\Dialysis\Enums\UfStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisSessionIndicator extends Model
{
    use BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'session_id', 'patient_id', 'prescription_id', 'calculated_at', 'calculated_by', 'calculated_by_user_id', 'data_source',
        'ktv_daugirdas', 'ktv_daugirdas_status', 'ktv_target', 'ktv_urr_estimated', 'urr_percent', 'urr_status',
        'uf_prescribed_ml', 'uf_achieved_ml', 'uf_rate_ml_h', 'uf_achievement_percent', 'uf_status',
        'prescribed_duration_minutes', 'effective_duration_minutes', 'time_efficiency_percent',
        'blood_flow_prescribed_ml_min', 'blood_flow_achieved_avg_ml_min', 'dialysate_flow_prescribed_ml_min', 'dialysate_flow_achieved_avg_ml_min',
        'pre_bun_mg_dl', 'post_bun_mg_dl', 'pre_creatinine_mg_dl', 'post_creatinine_mg_dl', 'pre_weight_kg', 'post_weight_kg', 'dry_weight_kg',
        'overall_adequacy_status', 'adequacy_score', 'deviations_count', 'warnings', 'calculation_notes', 'formula_used', 'data_completeness_percent',
    ];

    protected $appends = ['display_status', 'display_trigger', 'display_uf_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $indicator) => $indicator->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'calculated_at' => 'datetime',
            'warnings' => 'array',
            'formula_used' => 'array',
            'ktv_daugirdas' => 'decimal:3',
            'ktv_target' => 'decimal:3',
            'ktv_urr_estimated' => 'decimal:3',
            'urr_percent' => 'decimal:2',
            'uf_prescribed_ml' => 'decimal:2',
            'uf_achieved_ml' => 'decimal:2',
            'uf_rate_ml_h' => 'decimal:2',
            'uf_achievement_percent' => 'decimal:2',
            'time_efficiency_percent' => 'decimal:2',
            'blood_flow_prescribed_ml_min' => 'decimal:2',
            'blood_flow_achieved_avg_ml_min' => 'decimal:2',
            'dialysate_flow_prescribed_ml_min' => 'decimal:2',
            'dialysate_flow_achieved_avg_ml_min' => 'decimal:2',
            'pre_bun_mg_dl' => 'decimal:2',
            'post_bun_mg_dl' => 'decimal:2',
            'pre_creatinine_mg_dl' => 'decimal:2',
            'post_creatinine_mg_dl' => 'decimal:2',
            'pre_weight_kg' => 'decimal:2',
            'post_weight_kg' => 'decimal:2',
            'dry_weight_kg' => 'decimal:2',
            'adequacy_score' => 'decimal:2',
            'data_completeness_percent' => 'decimal:2',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(DialysisPrescription::class, 'prescription_id');
    }

    public function calculatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by_user_id');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisAdequacyStatus::tryFrom((string) $this->overall_adequacy_status)?->label() ?? 'Indicador');
    }

    public function displayTrigger(): Attribute
    {
        return Attribute::get(fn (): string => IndicatorCalculationTrigger::tryFrom((string) $this->calculated_by)?->label() ?? 'Cálculo');
    }

    public function displayUfStatus(): Attribute
    {
        return Attribute::get(fn (): string => UfStatus::tryFrom((string) $this->uf_status)?->label() ?? 'UF');
    }
}
