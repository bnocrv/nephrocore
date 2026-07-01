<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingExportStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingExportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingExport extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'batch_id', 'tiss_version_id', 'export_number', 'export_type', 'status', 'file_path', 'checksum', 'generated_at', 'generated_by', 'submitted_at', 'submitted_by', 'response_payload', 'error_message', 'metadata'];

    protected function casts(): array
    {
        return ['export_type' => InsuranceBillingExportType::class, 'status' => InsuranceBillingExportStatus::class, 'generated_at' => 'datetime', 'submitted_at' => 'datetime', 'response_payload' => 'array', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingBatch::class, 'batch_id');
    }

    public function tissVersion(): BelongsTo
    {
        return $this->belongsTo(TissVersion::class);
    }
}
