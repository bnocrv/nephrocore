<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Enums\FinancialReportStatus;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Models\FinancialReportTemplate;
use Throwable;

class FinancialReportRunService
{
    public function __construct(private readonly FinancialStrategicReportService $reports, private readonly FinancialExportService $exports, private readonly AuditLogger $audit, private readonly FinancialStrategicNotificationService $notifications) {}

    public function generate(FinancialReportType $type, array $filters, User $actor, ?FinancialReportTemplate $template = null): FinancialReportRun
    {
        $run = FinancialReportRun::query()->create(['unit_id' => $filters['unit_id'] ?? session('current_unit_id'), 'template_id' => $template?->id, 'report_type' => $type, 'title' => $template?->name ?? $type->label(), 'filters' => $filters, 'status' => FinancialReportStatus::Processing, 'generated_by' => $actor->id]);
        try {
            $payload = $this->reports->payload($type, $filters);
            $format = $filters['format'] ?? 'html';
            $file = $this->exports->export($run, $payload, $format, $actor);
            $run->update(['status' => FinancialReportStatus::Generated, 'generated_at' => now(), 'summary_payload' => $payload, 'file_path' => $file['path'], 'file_format' => $file['format'], 'checksum' => $file['checksum']]);
            $this->notifications->notifyMonthlyReport($run);
            $this->audit->info('financial_report.generated', $run, ['report_run_id' => $run->id, 'report_type' => $type->value, 'unit_id' => $run->unit_id, 'file_format' => $format]);
        } catch (Throwable $e) {
            $run->update(['status' => FinancialReportStatus::Failed, 'error_message' => $e->getMessage()]);
            $this->audit->failed('financial_report.generation_failed', $run, ['report_run_id' => $run->id, 'report_type' => $type->value, 'error' => $e->getMessage()]);
            throw $e;
        }

        return $run->refresh();
    }
}
