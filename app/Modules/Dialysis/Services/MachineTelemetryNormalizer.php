<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\MonitoringDataSource;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class MachineTelemetryNormalizer
{
    public function normalize(array $payload): array
    {
        $vitals = (array) Arr::get($payload, 'vitals', []);
        $therapy = (array) Arr::get($payload, 'therapy', []);
        $alarms = (array) Arr::get($payload, 'alarms', []);
        $firstAlarm = $alarms[0] ?? [];

        return array_filter([
            'measured_at' => $this->timestamp($payload),
            'source' => Arr::get($payload, 'source') === MonitoringDataSource::TdmsPrepared->value
                ? MonitoringDataSource::TdmsPrepared->value
                : MonitoringDataSource::MachinePrepared->value,
            'source_identifier' => Arr::get($payload, 'event_id') ?: Arr::get($payload, 'sequence') ?: Arr::get($payload, 'source_identifier'),
            'systolic_bp' => $this->integer(Arr::get($vitals, 'systolic_bp') ?? Arr::get($payload, 'systolic_bp')),
            'diastolic_bp' => $this->integer(Arr::get($vitals, 'diastolic_bp') ?? Arr::get($payload, 'diastolic_bp')),
            'heart_rate' => $this->integer(Arr::get($vitals, 'heart_rate') ?? Arr::get($payload, 'heart_rate')),
            'temperature' => $this->decimal(Arr::get($vitals, 'temperature') ?? Arr::get($payload, 'temperature')),
            'glucose' => $this->decimal(Arr::get($vitals, 'glucose') ?? Arr::get($payload, 'glucose')),
            'blood_flow_rate' => $this->integer(Arr::get($therapy, 'blood_flow_rate') ?? Arr::get($payload, 'blood_flow_rate')),
            'dialysate_flow_rate' => $this->integer(Arr::get($therapy, 'dialysate_flow_rate') ?? Arr::get($payload, 'dialysate_flow_rate')),
            'venous_pressure' => $this->integer(Arr::get($therapy, 'venous_pressure') ?? Arr::get($payload, 'venous_pressure')),
            'arterial_pressure' => $this->integer(Arr::get($therapy, 'arterial_pressure') ?? Arr::get($payload, 'arterial_pressure')),
            'transmembrane_pressure' => $this->integer(Arr::get($therapy, 'transmembrane_pressure') ?? Arr::get($payload, 'transmembrane_pressure')),
            'conductivity' => $this->decimal(Arr::get($therapy, 'conductivity') ?? Arr::get($payload, 'conductivity')),
            'ultrafiltration_volume' => $this->decimal(Arr::get($therapy, 'ultrafiltration_volume') ?? Arr::get($payload, 'ultrafiltration_volume')),
            'alarm_level' => Arr::get($firstAlarm, 'level') ?? Arr::get($payload, 'alarm_level'),
            'alarm_code' => Arr::get($firstAlarm, 'code') ?? Arr::get($payload, 'alarm_code'),
            'alarm_message' => Arr::get($firstAlarm, 'message') ?? Arr::get($payload, 'alarm_message'),
            'notes' => Arr::get($payload, 'notes'),
            'metadata' => [
                'integration' => 'machine_telemetry',
                'schema' => Arr::get($payload, 'schema', 'nephrocore.machine_telemetry.v1'),
                'raw_payload_hash' => hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
                'device' => Arr::only($payload, ['machine_code', 'serial_number', 'manufacturer', 'model']),
                'alarms' => $alarms,
                'prescription' => Arr::get($payload, 'prescription'),
                'ktv' => Arr::get($payload, 'ktv'),
                'ultrafiltration_rate' => $this->decimal(Arr::get($therapy, 'ultrafiltration_rate') ?? Arr::get($payload, 'ultrafiltration_rate')),
            ],
        ], fn ($value): bool => $value !== null && $value !== []);
    }

    private function timestamp(array $payload): Carbon
    {
        return Carbon::parse(Arr::get($payload, 'measured_at') ?? Arr::get($payload, 'timestamp') ?? now());
    }

    private function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function decimal(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
