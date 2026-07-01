<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SplFileObject;

class LaboratoryResultImportService
{
    public function __construct(
        private readonly ExamResultService $results,
        private readonly AuditLogger $audit,
    ) {}

    public function importCsv(string $path, User $actor): array
    {
        if (! is_file($path)) {
            throw ValidationException::withMessages(['file' => 'Arquivo CSV de laboratório não encontrado.']);
        }

        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);
        $file->setCsvControl(',');
        $headers = [];
        $summary = ['imported' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($file as $line => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }
            if ($line === 0) {
                $headers = array_map(fn ($value): string => trim((string) $value), $row);

                continue;
            }

            $record = array_combine($headers, array_pad($row, count($headers), null)) ?: [];
            $this->importRecord($record, $actor, $summary, $line + 1);
        }

        $this->audit->info('laboratory_results.csv_imported', $actor, $summary + ['path' => basename($path)]);

        return $summary;
    }

    public function importFhirDiagnosticReport(array $resource, User $actor): array
    {
        $entries = collect(Arr::get($resource, 'entry', []))
            ->map(fn (array $entry): array => (array) ($entry['resource'] ?? []));
        $observations = $entries->where('resourceType', 'Observation')->values();
        if (($resource['resourceType'] ?? null) === 'DiagnosticReport') {
            $observations = collect((array) Arr::get($resource, 'contained', []))->where('resourceType', 'Observation')->values();
        }

        $summary = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        foreach ($observations as $index => $observation) {
            $code = Arr::get($observation, 'code.coding.0.code') ?? Arr::get($observation, 'code.text');
            $record = [
                'request_number' => Arr::get($resource, 'identifier.0.value') ?? Arr::get($resource, 'resource.identifier.0.value'),
                'exam_code' => $code,
                'exam_name' => Arr::get($observation, 'code.text'),
                'result_value' => Arr::get($observation, 'valueQuantity.value') ?? Arr::get($observation, 'valueString'),
                'result_unit' => Arr::get($observation, 'valueQuantity.unit') ?? Arr::get($observation, 'valueQuantity.code'),
                'reference_range' => Arr::get($observation, 'referenceRange.0.text'),
                'resulted_at' => Arr::get($observation, 'effectiveDateTime') ?? Arr::get($resource, 'effectiveDateTime'),
                'is_abnormal' => collect((array) Arr::get($observation, 'interpretation', []))->isNotEmpty(),
                'is_critical' => collect((array) Arr::get($observation, 'interpretation', []))->contains(fn ($item): bool => in_array(Arr::get($item, 'coding.0.code'), ['HH', 'LL', 'AA'], true)),
                'critical_reason' => Arr::get($observation, 'interpretation.0.text'),
            ];
            $this->importRecord($record, $actor, $summary, $index + 1);
        }

        $this->audit->info('laboratory_results.fhir_imported', $actor, $summary);

        return $summary;
    }

    private function importRecord(array $record, User $actor, array &$summary, int $line): void
    {
        try {
            DB::transaction(function () use ($record, $actor): void {
                $item = $this->resolveItem($record);
                $metadata = (array) ($item->metadata ?? []);
                $metadata['laboratory_import'] = [
                    'imported_at' => now()->toIso8601String(),
                    'source' => $record['source'] ?? 'laboratory',
                    'external_id' => $record['external_id'] ?? null,
                    'raw_hash' => hash('sha256', json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
                ];
                $item->forceFill(['metadata' => $metadata])->save();
                $this->results->storeManualResult($item, [
                    'result_value' => $record['result_value'] ?? null,
                    'result_unit' => $record['result_unit'] ?? null,
                    'reference_range' => $record['reference_range'] ?? null,
                    'result_text' => $record['result_text'] ?? null,
                    'is_abnormal' => filter_var($record['is_abnormal'] ?? false, FILTER_VALIDATE_BOOL),
                    'is_critical' => filter_var($record['is_critical'] ?? false, FILTER_VALIDATE_BOOL),
                    'critical_reason' => $record['critical_reason'] ?? null,
                    'resulted_at' => $record['resulted_at'] ?? now(),
                ], $actor);
            });
            $summary['imported']++;
        } catch (\Throwable $e) {
            $summary['skipped']++;
            $summary['errors'][] = ['line' => $line, 'message' => $e->getMessage()];
        }
    }

    private function resolveItem(array $record): ExamRequestItem
    {
        if ($uuid = $record['item_uuid'] ?? null) {
            return ExamRequestItem::query()->where('uuid', $uuid)->firstOrFail();
        }

        $request = null;
        if ($number = $record['request_number'] ?? null) {
            $request = ExamRequest::query()->where('request_number', $number)->first();
        }

        $query = ExamRequestItem::query()->when($request, fn ($q) => $q->where('exam_request_id', $request->id));
        if ($code = $record['exam_code'] ?? null) {
            $query->where('exam_code', $code);
        } elseif ($name = $record['exam_name'] ?? null) {
            $query->where('exam_name', $name);
        } else {
            throw ValidationException::withMessages(['exam' => 'Registro sem item, código ou nome do exame.']);
        }

        return $query->latest('created_at')->firstOrFail();
    }
}
