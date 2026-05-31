<?php

namespace App\Modules\ClinicalProtocols\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalProtocolRule extends Model
{
    protected $fillable = ['protocol_id', 'rule_type', 'metric', 'operator', 'threshold', 'parameters_json', 'active'];

    protected function casts(): array
    {
        return [
            'threshold' => 'decimal:4',
            'parameters_json' => 'array',
            'active' => 'boolean',
        ];
    }

    public function protocol(): BelongsTo
    {
        return $this->belongsTo(ClinicalProtocol::class, 'protocol_id');
    }
}
