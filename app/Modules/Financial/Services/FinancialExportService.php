<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Enums\FinancialReportFormat;
use App\Modules\Financial\Models\FinancialReportRun;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class FinancialExportService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function export(FinancialReportRun $run, array $payload, string $format, User $actor): array
    {
        $enum = FinancialReportFormat::tryFrom($format) ?? throw new InvalidArgumentException('Formato de exportação inválido.');
        $extension = $enum === FinancialReportFormat::Csv ? 'csv' : 'html';
        $content = $enum === FinancialReportFormat::Csv ? $this->csv($payload) : $this->html($payload, $enum);
        $path = 'financial-reports/'.$run->uuid.'.'.$extension;
        Storage::disk('local')->put($path, $content);
        $checksum = hash('sha256', $content);
        $this->audit->info('financial_report.exported', $run, ['report_run_id' => $run->id, 'file_format' => $enum->value, 'checksum' => $checksum, 'generated_by' => $actor->id]);

        return ['path' => $path, 'format' => $enum->value, 'checksum' => $checksum];
    }

    private function csv(array $payload): string
    {
        $rows = [['Relatório', $payload['label']], ['Competência', $payload['reference']], []];
        foreach ($payload['data'] as $key => $value) {
            if (is_array($value)) {
                $rows[] = [$key, json_encode($value, JSON_UNESCAPED_UNICODE)];
            } else {
                $rows[] = [$key, (string) $value];
            }
        }$stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row, ';');
        }rewind($stream);

        return stream_get_contents($stream);
    }

    private function html(array $payload, FinancialReportFormat $format): string
    {
        $json = json_encode($payload['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "<!doctype html><html lang=\"pt-BR\"><meta charset=\"utf-8\"><title>{$payload['label']}</title><style>body{font-family:Arial;padding:32px;color:#172033}pre{white-space:pre-wrap;background:#f3f6fa;padding:18px;border-radius:8px}</style><h1>{$payload['label']}</h1><p>Competência: {$payload['reference']} | Formato: {$format->label()}</p><pre>{$json}</pre></html>";
    }
}
