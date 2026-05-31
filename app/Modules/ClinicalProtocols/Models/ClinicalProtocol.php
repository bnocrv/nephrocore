<?php

namespace App\Modules\ClinicalProtocols\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolCategory;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolPriority;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ClinicalProtocol extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'name', 'code', 'category', 'description', 'active', 'requires_approval',
        'priority', 'version', 'recommendation_template', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_category', 'display_priority'];

    protected static function booted(): void
    {
        static::creating(fn (self $protocol) => $protocol->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'requires_approval' => 'boolean',
            'recommendation_template' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(ClinicalProtocolRule::class, 'protocol_id');
    }

    public function activeRules(): HasMany
    {
        return $this->rules()->where('active', true);
    }

    public function executions(): HasMany
    {
        return $this->hasMany(ClinicalProtocolExecution::class, 'protocol_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function displayCategory(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalProtocolCategory::tryFrom((string) $this->category)?->label() ?? 'Protocolo');
    }

    protected function displayPriority(): Attribute
    {
        return Attribute::get(fn (): string => ClinicalProtocolPriority::tryFrom((string) $this->priority)?->label() ?? 'Média');
    }
}
