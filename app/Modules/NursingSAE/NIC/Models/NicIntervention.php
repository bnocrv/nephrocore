<?php

namespace App\Modules\NursingSAE\NIC\Models;

use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NicIntervention extends Model
{
    protected $fillable = ['uuid', 'domain_id', 'class_id', 'code', 'title', 'definition', 'active', 'version', 'source_reference', 'keywords_json', 'metadata_json'];

    protected static function booted(): void
    {
        static::creating(fn (self $i) => $i->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'keywords_json' => 'array', 'metadata_json' => 'array'];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(NicDomain::class, 'domain_id');
    }

    public function nicClass(): BelongsTo
    {
        return $this->belongsTo(NicClass::class, 'class_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(NicActivity::class, 'intervention_id')->orderBy('sort_order');
    }

    public function nandaDiagnoses(): BelongsToMany
    {
        return $this->belongsToMany(NandaDiagnosis::class, 'nanda_nic_mappings', 'nic_intervention_id', 'nanda_diagnosis_id')->withPivot(['strength', 'rationale', 'active'])->withTimestamps();
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(NandaNicMapping::class, 'nic_intervention_id');
    }
}
