<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DialysisFacilitySeeder extends Seeder
{
    public function run(): void
    {
        $activeColumn = Schema::hasColumn('units', 'active') ? 'active' : (Schema::hasColumn('units', 'is_active') ? 'is_active' : null);
        $unitQuery = Unit::query();
        if ($activeColumn) {
            $unitQuery->where($activeColumn, true);
        }
        $mainQuery = clone $unitQuery;
        if (Schema::hasColumn('units', 'is_main')) {
            $mainQuery->where('is_main', true);
        }
        $unit = $mainQuery->first() ?: $unitQuery->first();
        if (! $unit) {
            return;
        }

        $sector = DialysisSector::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'HD'], ['uuid' => (string) Str::uuid(), 'name' => 'Setor Hemodiálise', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true, 'sort_order' => 1]);
        $main = DialysisRoom::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'HD-PRINCIPAL'], ['uuid' => (string) Str::uuid(), 'sector_id' => $sector->id, 'name' => 'Sala HD Principal', 'room_type' => DialysisRoomType::Hemodialysis->value, 'capacity' => 10, 'status' => DialysisRoomStatus::Operational->value, 'active' => true, 'sort_order' => 1]);
        $iso = DialysisRoom::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'HD-ISO'], ['uuid' => (string) Str::uuid(), 'sector_id' => $sector->id, 'name' => 'Sala Isolamento', 'room_type' => DialysisRoomType::Isolation->value, 'capacity' => 2, 'status' => DialysisRoomStatus::Operational->value, 'active' => true, 'sort_order' => 2]);

        foreach (range(1, 10) as $i) {
            DialysisStation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => sprintf('HD-P%02d', $i)], ['uuid' => (string) Str::uuid(), 'sector_id' => $sector->id, 'room_id' => $main->id, 'name' => 'Poltrona '.$i, 'station_number' => $i, 'station_type' => DialysisStationType::Chair->value, 'row_label' => $i <= 5 ? 'A' : 'B', 'column_label' => (string) (($i - 1) % 5 + 1), 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true, 'has_water_point' => true, 'has_oxygen' => $i <= 2, 'has_vacuum' => $i <= 2]);
        }

        foreach (range(1, 2) as $i) {
            DialysisStation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => sprintf('HD-ISO%02d', $i)], ['uuid' => (string) Str::uuid(), 'sector_id' => $sector->id, 'room_id' => $iso->id, 'name' => 'Isolamento '.$i, 'station_number' => $i, 'station_type' => DialysisStationType::IsolationStation->value, 'row_label' => 'ISO', 'column_label' => (string) $i, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true, 'isolation_capable' => true, 'has_water_point' => true, 'has_oxygen' => true, 'has_vacuum' => true, 'has_power_backup' => true]);
        }

        DialysisStation::query()->updateOrCreate(['unit_id' => $unit->id, 'code' => 'HD-EMERG'], ['uuid' => (string) Str::uuid(), 'sector_id' => $sector->id, 'room_id' => $main->id, 'name' => 'Posição Emergência', 'station_number' => 99, 'station_type' => DialysisStationType::EmergencyStation->value, 'row_label' => 'E', 'column_label' => '1', 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true, 'emergency_capable' => true, 'has_water_point' => true, 'has_oxygen' => true, 'has_vacuum' => true, 'has_power_backup' => true]);

        $main->forceFill(['capacity' => $main->stations()->active()->count()])->save();
        $iso->forceFill(['capacity' => $iso->stations()->active()->count()])->save();
    }
}
