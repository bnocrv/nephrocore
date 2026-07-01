<?php

namespace App\Modules\NursingSAE\NANDA\Models;

use App\Modules\NursingSAE\NANDA\Enums\NandaIndicatorType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NandaDiagnosisIndicator extends Model
{
    protected $fillable = ['diagnosis_id', 'indicator_type', 'description', 'weight', 'active'];

    protected $appends = ['display_type'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(NandaDiagnosis::class, 'diagnosis_id');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => NandaIndicatorType::tryFrom((string) $this->indicator_type)?->label() ?? 'Indicador');
    }
}
