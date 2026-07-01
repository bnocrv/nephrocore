<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Financial\Enums\FinancialReportFormat;
use App\Modules\Financial\Enums\FinancialReportStatus;
use App\Modules\Financial\Enums\FinancialReportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FinancialReportRun extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'template_id', 'report_type', 'title', 'filters', 'status', 'generated_at', 'generated_by', 'file_path', 'file_format', 'checksum', 'summary_payload', 'error_message', 'metadata'];

    protected function casts(): array
    {
        return ['report_type' => FinancialReportType::class, 'status' => FinancialReportStatus::class, 'file_format' => FinancialReportFormat::class, 'filters' => 'array', 'summary_payload' => 'array', 'metadata' => 'array', 'generated_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(FinancialReportTemplate::class, 'template_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
