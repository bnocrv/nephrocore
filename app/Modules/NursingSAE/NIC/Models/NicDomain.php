<?php

namespace App\Modules\NursingSAE\NIC\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NicDomain extends Model
{
    protected $fillable = ['code', 'name', 'description', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function classes(): HasMany
    {
        return $this->hasMany(NicClass::class, 'domain_id')->orderBy('sort_order');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(NicIntervention::class, 'domain_id');
    }
}
