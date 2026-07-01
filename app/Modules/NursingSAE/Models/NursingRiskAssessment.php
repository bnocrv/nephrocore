<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\NursingSAE\Enums\NursingRiskClassification;
use App\Modules\NursingSAE\Enums\NursingRiskType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingRiskAssessment extends Model
{
    protected $fillable = ['sae_record_id', 'risk_type', 'score', 'classification', 'details_json', 'assessed_by', 'assessed_at'];

    protected $appends = ['display_type', 'display_classification'];

    protected function casts(): array
    {
        return ['details_json' => 'array', 'assessed_at' => 'datetime'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => NursingRiskType::tryFrom((string) $this->risk_type)?->label() ?? 'Risco');
    }

    public function displayClassification(): Attribute
    {
        return Attribute::get(fn () => NursingRiskClassification::tryFrom((string) $this->classification)?->label() ?? 'Baixo');
    }
}
