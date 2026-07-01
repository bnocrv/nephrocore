<?php

namespace App\Modules\NursingSAE\NANDA\Models;

use App\Modules\NursingSAE\NANDA\Enums\NandaDiagnosticType;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NandaDiagnosis extends Model
{
    protected $fillable = ['uuid', 'domain_id', 'class_id', 'code', 'title', 'definition', 'diagnostic_type', 'active', 'version', 'source_reference', 'keywords_json', 'metadata_json'];

    protected $appends = ['display_type'];

    protected static function booted(): void
    {
        static::creating(fn (self $d) => $d->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'keywords_json' => 'array', 'metadata_json' => 'array'];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(NandaDomain::class, 'domain_id');
    }

    public function nandaClass(): BelongsTo
    {
        return $this->belongsTo(NandaClass::class, 'class_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(NandaDiagnosisIndicator::class, 'diagnosis_id');
    }

    public function nicInterventions(): BelongsToMany
    {
        return $this->belongsToMany(NicIntervention::class, 'nanda_nic_mappings', 'nanda_diagnosis_id', 'nic_intervention_id')->withPivot(['strength', 'rationale', 'active'])->withTimestamps();
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => NandaDiagnosticType::tryFrom((string) $this->diagnostic_type)?->label() ?? 'Diagnóstico');
    }
}
