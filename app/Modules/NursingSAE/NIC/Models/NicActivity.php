<?php

namespace App\Modules\NursingSAE\NIC\Models;

use App\Modules\NursingSAE\NIC\Enums\NicActivityType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NicActivity extends Model
{
    protected $fillable = ['intervention_id', 'description', 'activity_type', 'default_frequency', 'default_shift', 'requires_check', 'active', 'sort_order'];

    protected $appends = ['display_type'];

    protected function casts(): array
    {
        return ['requires_check' => 'boolean', 'active' => 'boolean'];
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(NicIntervention::class, 'intervention_id');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => NicActivityType::tryFrom((string) $this->activity_type)?->label() ?? 'Atividade');
    }
}
