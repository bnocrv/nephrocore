<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Dialysis\Enums\DialysisMachineProtocol;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DialysisMachineSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DialysisFacilitySeeder::class);

        $activeColumn = Schema::hasColumn('units', 'active') ? 'active' : (Schema::hasColumn('units', 'is_active') ? 'is_active' : null);
        $unitQuery = Unit::query();
        if ($activeColumn) {
            $unitQuery->where($activeColumn, true);
        }
        $unit = $unitQuery->first();
        if (! $unit) {
            return;
        }

        $stations = DialysisStation::query()->where('unit_id', $unit->id)->orderBy('code')->get()->keyBy('code');
        $machines = [
            ['HD-MQ-001', 'Fresenius', '4008S', 'FR4008S-001', 'HD-P01', true, now()->subMonths(2), now()->addMonths(4), now()->subMonths(1), now()->addMonths(11)],
            ['HD-MQ-002', 'Fresenius', '5008', 'FR5008-002', 'HD-P02', true, now()->subMonths(7), now()->subDay(), now()->subMonths(13), now()->subDay()],
            ['HD-MQ-003', 'B. Braun', 'Dialog+', 'BB-DIALOG-003', 'HD-P03', false, now()->subMonth(), now()->addMonths(5), now()->subMonths(2), now()->addMonths(10)],
            ['HD-MQ-004', 'Nipro', 'Surdial', 'NP-SURDIAL-004', 'HD-ISO01', false, now()->subWeeks(3), now()->addMonths(6), now()->subWeeks(2), now()->addMonths(12)],
        ];

        foreach ($machines as [$code, $manufacturer, $model, $serial, $stationCode, $tdms, $lastPm, $nextPm, $lastCal, $nextCal]) {
            $station = $stations->get($stationCode);
            DialysisMachine::query()->updateOrCreate(
                ['unit_id' => $unit->id, 'code' => $code],
                [
                    'uuid' => (string) Str::uuid(),
                    'sector_id' => $station?->sector_id,
                    'room_id' => $station?->room_id,
                    'station_id' => $station?->id,
                    'name' => "{$manufacturer} {$model}",
                    'manufacturer' => $manufacturer,
                    'model' => $model,
                    'serial_number' => $serial,
                    'asset_tag' => str_replace('HD-MQ', 'PAT-HD', $code),
                    'manufacture_year' => 2021,
                    'acquisition_date' => now()->subYears(2)->toDateString(),
                    'installation_date' => now()->subYears(2)->addMonth()->toDateString(),
                    'software_version' => $manufacturer === 'Fresenius' ? 'v4.2' : 'v3.8',
                    'firmware_version' => 'fw-'.substr($serial, -3),
                    'status' => $nextPm->isPast() ? DialysisMachineStatus::Maintenance->value : DialysisMachineStatus::Available->value,
                    'active' => true,
                    'available' => ! $nextPm->isPast(),
                    'blocked' => $nextPm->isPast(),
                    'block_reason' => $nextPm->isPast() ? 'Manutenção preventiva vencida' : null,
                    'last_preventive_maintenance_at' => $lastPm,
                    'next_preventive_maintenance_at' => $nextPm,
                    'last_calibration_at' => $lastCal,
                    'next_calibration_at' => $nextCal,
                    'last_disinfection_at' => now()->subDay(),
                    'supports_tdms' => $tdms,
                    'communication_protocol' => $tdms ? DialysisMachineProtocol::TdmsPrepared->value : DialysisMachineProtocol::None->value,
                    'integration_identifier' => $tdms ? 'TDMS-'.$code : null,
                    'technical_notes' => 'Cadastro inicial controlado para base técnica HD.',
                ]
            );
        }
    }
}
