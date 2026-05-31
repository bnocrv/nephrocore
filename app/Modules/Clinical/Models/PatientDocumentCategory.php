<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientDocumentCategory extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'name', 'slug', 'description', 'icon', 'color',
        'requires_expiration_date', 'requires_approval', 'is_required', 'active',
        'sort_order', 'metadata', 'created_by', 'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $category) => $category->uuid ??= (string) Str::uuid());
        static::saving(fn (self $category) => $category->slug = $category->slug ?: Str::slug($category->name));
    }

    protected function casts(): array
    {
        return [
            'requires_expiration_date' => 'boolean',
            'requires_approval' => 'boolean',
            'is_required' => 'boolean',
            'active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class, 'category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
