<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleBlockType;
use App\Modules\Dialysis\Enums\HemodialysisSchedulePriority;
use App\Modules\Dialysis\Enums\HemodialysisScheduleRecurrenceType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleSlotStatus;
use App\Modules\Dialysis\Enums\HemodialysisScheduleSlotType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleStatus;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisScheduleSlot;
use App\Modules\Dialysis\Models\HemodialysisScheduleTemplate;
use App\Modules\Dialysis\Models\HemodialysisShift;
use Illuminate\Database\Seeder;

class HemodialysisScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $unitId = (int) (\DB::table('units')->value('id') ?? 0);
        if (! $unitId) {
            return;
        }$shifts = collect([['Manhã', 'morning', '06:00', '11:00'], ['Tarde', 'afternoon', '12:00', '17:00'], ['Noite', 'evening', '18:00', '23:00']])->map(fn ($s, $i) => HemodialysisShift::query()->updateOrCreate(['unit_id' => $unitId, 'code' => $s[1]], ['name' => $s[0], 'starts_at' => $s[2], 'ends_at' => $s[3], 'active' => true, 'sort_order' => $i + 1]));
        $patients = Patient::query()->where('unit_id', $unitId)->where('active', true)->limit(3)->get();
        $stations = DialysisStation::query()->where('unit_id', $unitId)->where('active', true)->limit(4)->get();
        foreach ($patients as $i => $patient) {
            $station = $stations->get($i);
            if (! $station) {
                continue;
            }$template = HemodialysisScheduleTemplate::query()->firstOrCreate(['unit_id' => $unitId, 'patient_id' => $patient->id], ['status' => HemodialysisScheduleStatus::Active->value, 'recurrence_type' => HemodialysisScheduleRecurrenceType::Weekly->value, 'weekdays' => [1, 3, 5], 'valid_from' => today()->startOfWeek()]);
            foreach ([1, 3, 5] as $weekday) {
                $slot = HemodialysisScheduleSlot::query()->firstOrCreate(['unit_id' => $unitId, 'template_id' => $template->id, 'weekday' => $weekday], ['patient_id' => $patient->id, 'shift_id' => $shifts[0]->id, 'room_id' => $station->room_id, 'station_id' => $station->id, 'machine_id' => $station->machine?->id, 'starts_at' => '06:00', 'ends_at' => '11:00', 'slot_type' => HemodialysisScheduleSlotType::Fixed->value, 'status' => HemodialysisScheduleSlotStatus::Reserved->value, 'priority' => HemodialysisSchedulePriority::Routine->value]);
                $date = today()->startOfWeek()->addDays($weekday - 1);
                HemodialysisScheduleOccurrence::query()->firstOrCreate(['schedule_slot_id' => $slot->id, 'occurrence_date' => $date], ['unit_id' => $unitId, 'template_id' => $template->id, 'patient_id' => $patient->id, 'shift_id' => $slot->shift_id, 'room_id' => $slot->room_id, 'station_id' => $slot->station_id, 'machine_id' => $slot->machine_id, 'status' => HemodialysisOccurrenceStatus::Scheduled->value, 'occurrence_type' => HemodialysisOccurrenceType::Regular->value]);
            }
        }$station = $stations->last();
        if ($station) {
            HemodialysisScheduleBlock::query()->firstOrCreate(['unit_id' => $unitId, 'station_id' => $station->id, 'title' => 'Manutenção preventiva da cadeira'], ['block_type' => HemodialysisScheduleBlockType::Maintenance->value, 'starts_at' => today()->startOfDay(), 'ends_at' => today()->endOfDay(), 'active' => true]);
        }
    }
}
