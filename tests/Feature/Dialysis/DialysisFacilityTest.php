<?php

namespace Tests\Feature\Dialysis;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Services\DialysisCapacityService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DialysisFacilityTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade HD Teste'));
    }

    public function test_creates_sector_room_station_and_capacity_dashboard_audit(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sectors.store'), $this->sectorPayload())
            ->assertRedirect();
        $sector = DialysisSector::query()->where('code', 'HD-A')->firstOrFail();

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.rooms.store'), $this->roomPayload($sector))
            ->assertRedirect();
        $room = DialysisRoom::query()->where('code', 'SALA-A')->firstOrFail();

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.stations.store'), $this->stationPayload($room, $sector))
            ->assertRedirect();

        $station = DialysisStation::query()->where('code', 'P01')->firstOrFail();
        $this->assertTrue($station->available);
        $this->assertSame(1, app(DialysisCapacityService::class)->summary()['available']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_station.created']);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Cadeiras HD')
            ->assertSee('HD disponíveis');
    }

    public function test_unique_code_and_station_number_rules(): void
    {
        $admin = $this->userWithRole('administrator');
        [$sector, $room] = $this->facility();

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sectors.store'), $this->sectorPayload(['code' => $sector->code]))
            ->assertSessionHasErrors('code');

        DialysisStation::query()->create($this->stationData($room, $sector, ['code' => 'P01', 'station_number' => 1]));

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.stations.store'), $this->stationPayload($room, $sector, ['code' => 'P02', 'station_number' => 1]))
            ->assertSessionHasErrors('station_number');
    }

    public function test_status_block_maintenance_map_and_notifications(): void
    {
        $nurse = $this->userWithRole('nurse');
        [$sector, $room] = $this->facility();
        $station = DialysisStation::query()->create($this->stationData($room, $sector));

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.stations.maintenance', $station))
            ->assertRedirect();
        $this->assertSame(DialysisStationStatus::Maintenance->value, $station->refresh()->status);
        $this->assertFalse($station->available);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_station.status_changed']);
        $this->assertTrue($nurse->notifications()->where('data->title', 'Posição em manutenção')->exists());

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.stations.block', $station))
            ->assertRedirect();
        $this->assertSame(DialysisStationStatus::Blocked->value, $station->refresh()->status);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.facility.map'))
            ->assertOk()
            ->assertSee($station->code);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_facility.map_viewed']);
    }

    public function test_room_inactive_blocks_available_station_and_multiunit_rbac(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');
        [$sector, $room] = $this->facility(['status' => DialysisRoomStatus::Inactive->value, 'active' => false]);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.stations.store'), $this->stationPayload($room, $sector))
            ->assertSessionHasErrors('status');

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra HD'));
        $otherSector = DialysisSector::query()->create(['unit_id' => $otherUnit, 'name' => 'Outro', 'code' => 'OUT', 'sector_type' => DialysisSectorType::Treatment->value]);

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.sectors.show', $otherSector))
            ->assertForbidden();

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.facility.index'))
            ->assertOk();
    }

    private function facility(array $roomOverrides = []): array
    {
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor A', 'code' => 'HD-A', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(array_merge(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala A', 'code' => 'SALA-A', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true], $roomOverrides));

        return [$sector, $room];
    }

    private function sectorPayload(array $overrides = []): array
    {
        return array_merge(['name' => 'Setor A', 'code' => 'HD-A', 'sector_type' => 'treatment', 'active' => true, 'sort_order' => 1], $overrides);
    }

    private function roomPayload(DialysisSector $sector, array $overrides = []): array
    {
        return array_merge(['sector_id' => $sector->id, 'name' => 'Sala A', 'code' => 'SALA-A', 'room_type' => 'hemodialysis', 'status' => 'operational', 'active' => true, 'capacity' => 0], $overrides);
    }

    private function stationPayload(DialysisRoom $room, DialysisSector $sector, array $overrides = []): array
    {
        return array_merge(['room_id' => $room->id, 'sector_id' => $sector->id, 'name' => 'Poltrona 1', 'code' => 'P01', 'station_number' => 1, 'station_type' => 'chair', 'status' => 'available', 'active' => true, 'available' => true, 'has_water_point' => true], $overrides);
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
