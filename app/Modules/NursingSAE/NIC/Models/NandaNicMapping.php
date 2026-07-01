<?php

namespace App\Modules\NursingSAE\NIC\Models;

use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use App\Modules\NursingSAE\NIC\Enums\NicMappingStrength;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NandaNicMapping extends Model
{
    protected $fillable = ['nanda_diagnosis_id', 'nic_intervention_id', 'strength', 'rationale', 'active'];

    protected $appends = ['display_strength'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function nandaDiagnosis(): BelongsTo
    {
        return $this->belongsTo(NandaDiagnosis::class, 'nanda_diagnosis_id');
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(NicIntervention::class, 'nic_intervention_id');
    }

    public function displayStrength(): Attribute
    {
        return Attribute::get(fn () => NicMappingStrength::tryFrom((string) $this->strength)?->label() ?? 'Mapeado');
    }
}
