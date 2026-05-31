<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'scope_type',
        'scope_id',
        'group',
        'key',
        'label',
        'description',
        'type',
        'value',
        'encrypted_value',
        'default_value',
        'options',
        'is_encrypted',
        'is_public',
        'is_editable',
        'is_required',
        'validation_rules',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_encrypted' => 'boolean',
            'is_public' => 'boolean',
            'is_editable' => 'boolean',
            'is_required' => 'boolean',
            'validation_rules' => 'array',
            'metadata' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeByGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    public function scopeByKey(Builder $query, string $key): Builder
    {
        return $query->where('key', $key);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopeEditable(Builder $query): Builder
    {
        return $query->where('is_editable', true);
    }

    public function scopeEncrypted(Builder $query): Builder
    {
        return $query->where('is_encrypted', true);
    }

    public function scopeForScope(Builder $query, ?string $scopeType, ?int $scopeId = null): Builder
    {
        return $query->where('scope_type', $scopeType)->where('scope_id', $scopeId);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('scope_type')->whereNull('scope_id');
    }

    public function effectiveValue(): mixed
    {
        if ($this->is_encrypted && $this->encrypted_value) {
            try {
                return Crypt::decryptString($this->encrypted_value);
            } catch (\Throwable) {
                return null;
            }
        }

        return $this->value ?? $this->default_value;
    }

    public function isSensitive(): bool
    {
        return $this->is_encrypted || $this->type === 'password' || str($this->key)->contains(['password', 'token', 'secret', 'key']);
    }

    public function maskedValue(): ?string
    {
        $value = $this->effectiveValue();

        if ($value === null || $value === '') {
            return null;
        }

        return $this->isSensitive() ? '********' : (string) $value;
    }
}
