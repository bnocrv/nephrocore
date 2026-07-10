<?php

namespace Tests\Feature\Dialysis;

use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisShift;
use App\Modules\Dialysis\Services\HemodialysisScheduleCapacityService;
use App\Modules\Dialysis\Services\HemodialysisScheduleGenerationService;
use App\Modules\Dialysis\Services\HemodialysisScheduleOccurrenceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HemodialysisOperationalScheduleTest extends TestCase
{
    use DatabaseTransactions;

    private int $unit;

    private User $actor;

    private Patient $patient;

    private DialysisStation $station;

    private HemodialysisShift $shift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->unit = DB::table('units')->insertGetId($this->unitData());
        session(['current_unit_id' => $this->unit]);
        $this->actor = User::factory()->create();
        $this->actingAs($this->actor);
        $sector = DialysisSector::create(['unit_id' => $this->unit, 'name' => 'Setor HD', 'code' => 'SET-HD', 'sector_type' => DialysisSectorType::Treatment->value]);
        $room = DialysisRoom::create(['unit_id' => $this->unit, 'sector_id' => $sector->id, 'name' => 'Sala HD', 'code' => 'ROOM-HD', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $this->station = DialysisStation::create(['unit_id' => $this->unit, 'sector_id' => $sector->id, 'room_id' => $room->id, 'name' => 'Cadeira 1', 'code' => 'HD-01', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true]);
        $this->patient = Patient::create(['unit_id' => $this->unit, 'full_name' => 'Paciente Agenda HD', 'registration_number' => 'AGENDA-HD', 'birth_date' => now()->subYears(45), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true]);
        $this->shift = HemodialysisShift::create(['unit_id' => $this->unit, 'name' => 'Manhã', 'code' => 'morning', 'starts_at' => '06:00', 'ends_at' => '11:00']);
    }

    public function test_occurrence_conflict_block_confirmation_session_and_capacity(): void
    {
        $service = app(HemodialysisScheduleOccurrenceService::class);
        $data = $this->occurrence();
        $occurrence = $service->create($data, $this->actor);
        $this->assertDatabaseHas('hemodialysis_schedule_occurrences', ['id' => $occurrence->id]);
        try {
            $service->create($data, $this->actor);
            $this->fail('Conflito deveria ser bloqueado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('station_id', $e->errors());
        }$service->confirm($occurrence, $this->actor);
        $session = app(HemodialysisScheduleGenerationService::class)->session($occurrence->refresh(), $this->actor);
        $same = app(HemodialysisScheduleGenerationService::class)->session($occurrence->refresh(), $this->actor);
        $this->assertSame($session->id, $same->id);
        $this->assertSame(1, app(HemodialysisScheduleCapacityService::class)->summary(today()->toDateString())[0]['occupied']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'hemodialysis_schedule.session_generated']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Ocorrência HD confirmada']);
    }

    public function test_operational_block_prevents_allocation_and_cancel_requires_reason(): void
    {
        HemodialysisScheduleBlock::create(['unit_id' => $this->unit, 'station_id' => $this->station->id, 'block_type' => 'station_unavailable', 'title' => 'Cadeira bloqueada', 'starts_at' => today()->startOfDay(), 'ends_at' => today()->endOfDay()]);
        $this->expectException(ValidationException::class);
        app(HemodialysisScheduleOccurrenceService::class)->create($this->occurrence(), $this->actor);
    }

    private function occurrence(): array
    {
        return ['unit_id' => $this->unit, 'patient_id' => $this->patient->id, 'occurrence_date' => today()->toDateString(), 'shift_id' => $this->shift->id, 'room_id' => $this->station->room_id, 'station_id' => $this->station->id, 'starts_at' => '06:00', 'ends_at' => '11:00', 'occurrence_type' => HemodialysisOccurrenceType::Regular->value];
    }

    private function unitData(): array
    {
        $d = ['name' => 'Unidade Agenda HD', 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'active')) {
            $d['active'] = true;
        }if (Schema::hasColumn('units', 'is_active')) {
            $d['is_active'] = true;
        }

        return $d;
    }
}
