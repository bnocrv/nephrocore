<?php

namespace App\Modules\NursingSAE\NIC\Models;

use App\Models\User;
use App\Modules\NursingSAE\Models\NursingPrescription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingPrescriptionNicLink extends Model
{
    protected $fillable = ['nursing_prescription_id', 'nic_intervention_id', 'selected_activities_json', 'prescribed_frequency', 'prescribed_shift', 'linked_by', 'linked_at'];

    protected function casts(): array
    {
        return ['selected_activities_json' => 'array', 'linked_at' => 'datetime'];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(NursingPrescription::class, 'nursing_prescription_id');
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(NicIntervention::class, 'nic_intervention_id');
    }

    public function linkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }
}
