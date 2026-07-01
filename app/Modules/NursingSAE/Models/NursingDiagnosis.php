<?php

namespace App\Modules\NursingSAE\Models;

use App\Modules\NursingSAE\Enums\NursingDiagnosisStatus;
use App\Modules\NursingSAE\Enums\NursingPriority;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NANDA\Models\NursingDiagnosisNandaLink;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NursingDiagnosis extends Model
{
    protected $fillable = ['sae_record_id', 'nanda_diagnosis_id', 'diagnosis_code', 'nanda_code', 'nanda_title', 'diagnostic_type', 'selected_nanda_indicators_json', 'title', 'description', 'related_factors', 'defining_characteristics', 'priority', 'status'];

    protected $appends = ['display_priority', 'display_status'];

    protected function casts(): array
    {
        return ['selected_nanda_indicators_json' => 'array'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function carePlans(): HasMany
    {
        return $this->hasMany(NursingCarePlan::class, 'diagnosis_id');
    }

    public function nandaDiagnosis(): BelongsTo
    {
        return $this->belongsTo(NandaDiagnosis::class, 'nanda_diagnosis_id');
    }

    public function nandaLink(): HasOne
    {
        return $this->hasOne(NursingDiagnosisNandaLink::class, 'nursing_diagnosis_id');
    }

    public function nocOutcomes(): HasMany
    {
        return $this->hasMany(PatientNursingOutcome::class, 'nursing_diagnosis_id');
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn () => NursingPriority::tryFrom((string) $this->priority)?->label() ?? 'Média');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => NursingDiagnosisStatus::tryFrom((string) $this->status)?->label() ?? 'Ativo');
    }
}
