<?php

namespace App\Modules\NursingSAE\NANDA\Models;

use App\Models\User;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingDiagnosisNandaLink extends Model
{
    protected $fillable = ['nursing_diagnosis_id', 'nanda_diagnosis_id', 'selected_indicators_json', 'confidence_score', 'linked_by', 'linked_at'];

    protected function casts(): array
    {
        return ['selected_indicators_json' => 'array', 'confidence_score' => 'decimal:2', 'linked_at' => 'datetime'];
    }

    public function nursingDiagnosis(): BelongsTo
    {
        return $this->belongsTo(NursingDiagnosis::class, 'nursing_diagnosis_id');
    }

    public function nandaDiagnosis(): BelongsTo
    {
        return $this->belongsTo(NandaDiagnosis::class, 'nanda_diagnosis_id');
    }

    public function linkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }
}
