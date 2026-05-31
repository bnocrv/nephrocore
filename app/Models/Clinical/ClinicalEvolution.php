<?php

namespace App\Models\Clinical;

use App\Enums\ClinicalEvolutionType;
use App\Models\Base\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalEvolution extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['patient_id', 'professional_id', 'evolution_type', 'content', 'visibility'];

    protected function casts(): array
    {
        return ['evolution_type' => ClinicalEvolutionType::class];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_id');
    }
}
