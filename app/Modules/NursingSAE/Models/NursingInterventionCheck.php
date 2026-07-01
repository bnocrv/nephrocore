<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\NursingSAE\Enums\NursingInterventionCheckStatus;
use App\Modules\NursingSAE\NIC\Models\NicActivity;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingInterventionCheck extends Model
{
    protected $fillable = ['prescription_id', 'nic_activity_id', 'activity_description', 'frequency', 'shift', 'assigned_to', 'scheduled_at', 'checked_by', 'checked_at', 'performed_at', 'status', 'notes', 'justification'];

    protected $appends = ['display_status'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'checked_at' => 'datetime', 'performed_at' => 'datetime'];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(NursingPrescription::class, 'prescription_id');
    }

    public function nicActivity(): BelongsTo
    {
        return $this->belongsTo(NicActivity::class, 'nic_activity_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => NursingInterventionCheckStatus::tryFrom((string) $this->status)?->label() ?? 'Pendente');
    }
}
