<?php

namespace App\Modules\Sus\Models;

use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Enums\SusApacItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusApacItem extends Model
{
    use Auditable,SoftDeletes;

    protected $fillable = ['uuid', 'apac_id', 'hemodialysis_session_id', 'performed_at', 'procedure_code', 'quantity', 'amount', 'status', 'notes', 'metadata'];

    protected function casts(): array
    {
        return ['performed_at' => 'datetime', 'amount' => 'decimal:2', 'status' => SusApacItemStatus::class, 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function apac(): BelongsTo
    {
        return $this->belongsTo(SusApac::class, 'apac_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }
}
