<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientAllergy extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'allergy_type', 'allergen', 'category', 'reaction_description',
        'severity', 'risk_level', 'active', 'confirmed', 'requires_alert', 'identified_at',
        'last_reaction_at', 'precautions', 'emergency_actions', 'notes', 'metadata',
        'created_by', 'updated_by',
    ];

    protected $appends = ['display_name', 'human_severity', 'human_status', 'risk_badge', 'alert_summary'];

    protected static function booted(): void
    {
        static::creating(fn (self $allergy) => $allergy->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'confirmed' => 'boolean',
            'requires_alert' => 'boolean',
            'identified_at' => 'date',
            'last_reaction_at' => 'date',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', AllergySeverity::Anaphylactic->value);
    }

    public function scopeRequiringAlert(Builder $query): Builder
    {
        return $query->where('requires_alert', true);
    }

    public function scopeSevere(Builder $query): Builder
    {
        return $query->whereIn('severity', [AllergySeverity::Severe->value, AllergySeverity::Anaphylactic->value]);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->allergen);
    }

    public function humanSeverity(): Attribute
    {
        return Attribute::get(fn (): string => AllergySeverity::tryFrom((string) $this->severity)?->label() ?? 'Não definida');
    }

    public function humanStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->active ? 'Ativa' : 'Inativa');
    }

    public function riskBadge(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->severity) {
            AllergySeverity::Anaphylactic->value => 'Anafilaxia',
            AllergySeverity::Severe->value => 'Grave',
            AllergySeverity::Moderate->value => 'Moderada',
            default => 'Baixa',
        });
    }

    public function alertSummary(): Attribute
    {
        return Attribute::get(fn (): string => $this->severity === AllergySeverity::Anaphylactic->value
            ? 'Alergia anafilática: alerta crítico'
            : ($this->requires_alert ? 'Alerta ativo para alergia' : 'Registro sem alerta'));
    }

    public function typeLabel(): string
    {
        return AllergyType::tryFrom((string) $this->allergy_type)?->label() ?? 'Outra';
    }
}
