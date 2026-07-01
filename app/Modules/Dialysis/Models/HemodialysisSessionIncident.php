<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisSessionIncident extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'incident_type', 'severity', 'title', 'description', 'occurred_at', 'resolved_at', 'conduct', 'outcome', 'requires_medical_review', 'reviewed_by', 'reviewed_at', 'status', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_type', 'display_severity', 'display_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $incident) => $incident->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'resolved_at' => 'datetime', 'reviewed_at' => 'datetime', 'requires_medical_review' => 'boolean', 'metadata' => 'array'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => HemodialysisIncidentType::tryFrom((string) $this->incident_type)?->label() ?? 'Intercorrência');
    }

    public function displaySeverity(): Attribute
    {
        return Attribute::get(fn (): string => HemodialysisIncidentSeverity::tryFrom((string) $this->severity)?->label() ?? 'Leve');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => HemodialysisIncidentStatus::tryFrom((string) $this->status)?->label() ?? 'Aberta');
    }
}
