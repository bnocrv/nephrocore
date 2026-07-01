<?php

namespace Tests\Feature\Dialysis;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DialysisMachineTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Máquinas HD'));
    }

    public function test_creates_edits_links_machine_and_updates_dashboard(): void
    {
        $admin = $this->userWithRole('administrator');
        [$sector, $room, $station] = $this->facility();

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.machines.store'), $this->machinePayload($station))
            ->assertRedirect();

        $machine = DialysisMachine::query()->where('code', 'HD-MQ-T01')->firstOrFail();
        $this->assertSame($room->id, $machine->room_id);
        $this->assertSame($sector->id, $machine->sector_id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_machine.created']);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->put(route('dialysis.machines.update', $machine), $this->machinePayload($station, ['model' => '5008S']))
            ->assertRedirect();

        $this->assertSame('5008S', $machine->refresh()->model);
        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($admin)->keyBy('key');
        $this->assertSame('1', $metrics->get('dialysis_machines_total')['value']);
    }

    public function test_serial_unique_station_single_active_machine_and_multiunit_rbac(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');
        [, , $station] = $this->facility();
        DialysisMachine::query()->create($this->machineData($station));

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.machines.store'), $this->machinePayload($station, ['code' => 'HD-MQ-T02']))
            ->assertSessionHasErrors('serial_number');

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.machines.store'), $this->machinePayload($station, ['code' => 'HD-MQ-T03', 'serial_number' => 'SER-003']))
            ->assertSessionHasErrors('station_id');

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade'));
        $otherMachine = DialysisMachine::query()->create($this->machineData(null, ['unit_id' => $otherUnit, 'code' => 'OUT-MQ', 'serial_number' => 'OUT-SER']));

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.machines.show', $otherMachine))
            ->assertForbidden();
    }

    public function test_move_block_unblock_event_resolve_map_audit_and_notifications(): void
    {
        $admin = $this->userWithRole('administrator');
        $nurse = $this->userWithRole('nurse');
        [, , $station] = $this->facility();
        $second = DialysisStation::query()->create($this->stationData($station->room, $station->sector, ['code' => 'P02', 'station_number' => 2]));
        $machine = DialysisMachine::query()->create($this->machineData($station));

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.machines.move', $machine), ['station_id' => $second->id])
            ->assertRedirect();
        $this->assertSame($second->id, $machine->refresh()->station_id);
        $this->assertDatabaseHas('dialysis_machine_events', ['machine_id' => $machine->id, 'event_type' => DialysisMachineEventType::Relocation->value]);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.machines.block', $machine), ['block_reason' => 'Falha de pressão'])
            ->assertRedirect();
        $this->assertTrue($machine->refresh()->blocked);
        $this->assertFalse($machine->available);
        $this->assertTrue($admin->notifications()->where('data->title', 'Máquina HD bloqueada')->exists());

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.machines.unblock', $machine))
            ->assertRedirect();
        $this->assertSame(DialysisMachineStatus::Available->value, $machine->refresh()->status);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.machines.events.store', $machine), $this->eventPayload())
            ->assertRedirect();
        $event = DialysisMachineEvent::query()->where('machine_id', $machine->id)->where('event_type', DialysisMachineEventType::Calibration->value)->firstOrFail();
        $this->assertSame(DialysisMachineEventStatus::Open->value, $event->status);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.machines.events.resolve', [$machine, $event]), ['resolution_notes' => 'Validado'])
            ->assertRedirect();
        $this->assertSame(DialysisMachineEventStatus::Completed->value, $event->refresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_machine_event.resolved']);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.facility.map'))
            ->assertOk()
            ->assertSee($machine->code);
    }

    public function test_maintenance_panel_calibration_due_and_auditor_access(): void
    {
        $auditor = $this->userWithRole('auditor');
        [, , $station] = $this->facility();
        DialysisMachine::query()->create($this->machineData($station, [
            'next_preventive_maintenance_at' => now()->subDay(),
            'next_calibration_at' => now()->subDay(),
            'status' => DialysisMachineStatus::Maintenance->value,
            'available' => false,
            'blocked' => true,
        ]));

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.machines.maintenance'))
            ->assertOk()
            ->assertSee('Preventivas vencidas')
            ->assertSee('Calibrações vencidas');

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($auditor)->keyBy('key');
        $this->assertSame('1', $metrics->get('dialysis_machine_maintenance_due')['value']);
        $this->assertSame('1', $metrics->get('dialysis_machine_calibration_due')['value']);
    }

    private function facility(): array
    {
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor A', 'code' => 'HD-A', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala A', 'code' => 'SALA-A', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $station = DialysisStation::query()->create($this->stationData($room, $sector));

        return [$sector, $room, $station];
    }

    private function machinePayload(?DialysisStation $station, array $overrides = []): array
    {
        return array_merge(['code' => 'HD-MQ-T01', 'manufacturer' => 'Fresenius', 'model' => '4008S', 'serial_number' => 'SER-001', 'asset_tag' => 'PAT-001', 'station_id' => $station?->id, 'status' => 'available', 'active' => true, 'available' => true, 'blocked' => false, 'supports_tdms' => true, 'communication_protocol' => 'tdms_prepared', 'next_preventive_maintenance_at' => now()->addMonth()->format('Y-m-d H:i:s'), 'next_calibration_at' => now()->addMonths(6)->format('Y-m-d H:i:s')], $overrides);
    }

    private function machineData(?DialysisStation $station, array $overrides = []): array
    {
        return array_merge(['unit_id' => $this->unitId, 'sector_id' => $station?->sector_id, 'room_id' => $station?->room_id, 'station_id' => $station?->id, 'code' => 'HD-MQ-T01', 'manufacturer' => 'Fresenius', 'model' => '4008S', 'serial_number' => 'SER-001', 'status' => DialysisMachineStatus::Available->value, 'active' => true, 'available' => true, 'blocked' => false, 'supports_tdms' => true, 'communication_protocol' => 'tdms_prepared', 'next_preventive_maintenance_at' => now()->addMonth(), 'next_calibration_at' => now()->addMonths(6)], $overrides);
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge(['event_type' => 'calibration', 'severity' => 'warning', 'title' => 'Calibração manual', 'description' => 'Calibração registrada em bancada', 'occurred_at' => now()->format('Y-m-d H:i:s'), 'status' => 'open', 'next_due_at' => now()->addYear()->format('Y-m-d H:i:s')], $overrides);
    }

    private function stationData(DialysisRoom $room, DialysisSector $sector, array $overrides = []): array
    {
        return array_merge(['unit_id' => $this->unitId, 'room_id' => $room->id, 'sector_id' => $sector->id, 'name' => 'Poltrona 1', 'code' => 'P01', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true, 'has_water_point' => true], $overrides);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
