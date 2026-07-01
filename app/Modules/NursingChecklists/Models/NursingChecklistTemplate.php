<?php

namespace App\Modules\NursingChecklists\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\NursingChecklists\Enums\NursingChecklistContextType;
use App\Modules\NursingChecklists\Enums\NursingChecklistType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingChecklistTemplate extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'name', 'code', 'description', 'checklist_type', 'context_type', 'active', 'requires_signature', 'sort_order', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_type', 'display_context'];

    protected static function booted(): void
    {
        static::creating(fn (self $template) => $template->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'requires_signature' => 'boolean', 'metadata' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeForContext(Builder $query, string $context): Builder
    {
        return $query->where('context_type', $context);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('checklist_type', $type);
    }

    public function items(): HasMany
    {
        return $this->hasMany(NursingChecklistTemplateItem::class, 'template_id')->orderBy('sort_order')->orderBy('id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(NursingChecklistRun::class, 'template_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => NursingChecklistType::tryFrom((string) $this->checklist_type)?->label() ?? 'Checklist');
    }

    public function displayContext(): Attribute
    {
        return Attribute::get(fn (): string => NursingChecklistContextType::tryFrom((string) $this->context_type)?->label() ?? 'Contexto');
    }
}
