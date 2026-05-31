<?php

namespace App\Models\Clinical;

use App\Enums\ClinicalAlertType;
use App\Models\Base\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalAlert extends Model
{
    protected $fillable = ['patient_id', 'type', 'severity', 'message', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['type' => ClinicalAlertType::class, 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
