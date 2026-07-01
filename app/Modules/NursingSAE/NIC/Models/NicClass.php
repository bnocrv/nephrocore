<?php

namespace App\Modules\NursingSAE\NIC\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NicClass extends Model
{
    protected $table = 'nic_classes';

    protected $fillable = ['domain_id', 'code', 'name', 'description', 'sort_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(NicDomain::class, 'domain_id');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(NicIntervention::class, 'class_id')->orderBy('code');
    }
}
