<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingHistory extends Model
{
    protected $fillable = ['sae_record_id', 'main_complaint', 'clinical_history', 'allergies', 'vascular_access_notes', 'functional_status', 'nutrition_notes', 'psychosocial_notes', 'risk_notes', 'collected_by', 'collected_at'];

    protected function casts(): array
    {
        return ['collected_at' => 'datetime'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
