<?php

namespace App\Models\Clinical;

use App\Models\Base\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalRecord extends Model
{
    protected $fillable = [
        'patient_id',
        'chief_complaint',
        'clinical_history',
        'family_history',
        'allergies',
        'chronic_diseases',
        'current_medications',
        'observations',
        'started_at',
        'blood_type',
        'clinical_summary',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
