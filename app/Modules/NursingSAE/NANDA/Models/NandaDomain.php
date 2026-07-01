<?php

namespace App\Modules\NursingSAE\NANDA\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NandaDomain extends Model
{
    protected $fillable = ['code', 'name', 'description', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function classes(): HasMany
    {
        return $this->hasMany(NandaClass::class, 'domain_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(NandaDiagnosis::class, 'domain_id');
    }
}
