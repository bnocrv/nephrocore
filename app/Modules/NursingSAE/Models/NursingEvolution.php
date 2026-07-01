<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Enums\NursingEvolutionType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingEvolution extends Model
{
    protected $fillable = ['sae_record_id', 'session_id', 'evolution_type', 'subjective', 'objective', 'assessment', 'plan', 'notes', 'recorded_by', 'recorded_at'];

    protected $appends = ['display_type'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => NursingEvolutionType::tryFrom((string) $this->evolution_type)?->label() ?? 'Evolução');
    }
}
