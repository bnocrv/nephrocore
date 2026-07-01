<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TissVersion extends Model
{
    use Auditable,SoftDeletes;

    protected $fillable = ['uuid', 'code', 'description', 'schema_version', 'active', 'metadata'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }
}
