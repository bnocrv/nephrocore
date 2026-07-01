<?php

namespace App\Modules\NursingSAE\NANDA\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NandaClass extends Model
{
    protected $table = 'nanda_classes';

    protected $fillable = ['domain_id', 'code', 'name', 'description', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(NandaDomain::class, 'domain_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(NandaDiagnosis::class, 'class_id');
    }
}
