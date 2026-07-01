<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamSampleType;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExamCatalogItem extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'code', 'name', 'category', 'sample_type', 'unit_of_measure', 'reference_range', 'requires_fasting', 'default_priority', 'active', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_category', 'display_sample_type', 'display_priority'];

    protected function casts(): array
    {
        return ['requires_fasting' => 'boolean', 'active' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->uuid ??= (string) Str::uuid());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExamRequestItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayCategory(): Attribute
    {
        return Attribute::get(fn () => ExamCategory::tryFrom((string) $this->category)?->label() ?? 'Outros');
    }

    public function displaySampleType(): Attribute
    {
        return Attribute::get(fn () => ExamSampleType::tryFrom((string) $this->sample_type)?->label() ?? null);
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn () => ExamRequestPriority::tryFrom((string) $this->default_priority)?->label() ?? null);
    }
}
