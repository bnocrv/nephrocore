<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\NursingSAE\Enums\NursingCarePlanStatus;
use App\Modules\NursingSAE\Enums\NursingPriority;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NursingCarePlan extends Model
{
    protected $fillable = ['sae_record_id', 'diagnosis_id', 'goal', 'expected_outcome', 'target_date', 'priority', 'status', 'responsible_id'];

    protected $appends = ['display_priority', 'display_status'];

    protected function casts(): array
    {
        return ['target_date' => 'date'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(NursingDiagnosis::class, 'diagnosis_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(NursingPrescription::class, 'care_plan_id');
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn () => NursingPriority::tryFrom((string) $this->priority)?->label() ?? 'Média');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => NursingCarePlanStatus::tryFrom((string) $this->status)?->label() ?? 'Ativo');
    }
}
