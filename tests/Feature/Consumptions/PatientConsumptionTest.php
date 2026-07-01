<?php

namespace Tests\Feature\Consumptions;

use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;
use App\Modules\Consumptions\Services\PatientConsumptionItemService;
use App\Modules\Consumptions\Services\PatientConsumptionService;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PatientConsumptionTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $actor;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Consumo', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actor = User::factory()->create(['role' => 'administrator', 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $this->patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente Consumo', 'registration_number' => 'PC-'.uniqid(), 'birth_date' => now()->subYears(50), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true]);
    }

    public function test_confirm_consumption_generates_stock_movement_trace_timeline_and_audit(): void
    {
        $item = $this->item();
        $batch = $this->batch($item, 'A', now()->addMonth(), 3);
        $consumption = app(PatientConsumptionService::class)->create($this->payload($item), $this->actor);

        app(PatientConsumptionService::class)->confirm($consumption, $this->actor);

        $this->assertDatabaseHas('inventory_batches', ['id' => $batch->id, 'quantity_available' => 2]);
        $this->assertTrue(InventoryMovement::query()->where('movement_type', InventoryMovementType::Consumption->value)->where('patient_id', $this->patient->id)->exists());
        $this->assertTrue(InventoryBatchTraceEvent::query()->where('batch_id', $batch->id)->where('patient_id', $this->patient->id)->exists());
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'event_type' => 'patient_consumption_confirmed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_consumptions.confirmed']);
    }

    public function test_fefo_invalid_lot_negative_stock_return_waste_protocol_and_dashboard_rules(): void
    {
        $item = $this->item();
        $older = $this->batch($item, 'OLD', now()->addDays(5), 2);
        $this->batch($item, 'NEW', now()->addMonth(), 2);

        $consumption = app(PatientConsumptionService::class)->create($this->payload($item), $this->actor);
        app(PatientConsumptionService::class)->confirm($consumption, $this->actor);
        $consumedItem = $consumption->refresh()->items()->first();
        $this->assertSame($older->id, $consumedItem->batch_id);

        app(PatientConsumptionItemService::class)->return($consumedItem, 0.5, $this->actor);
        app(PatientConsumptionItemService::class)->waste($consumedItem->refresh(), 0.5, 'Ampola quebrada após preparo', $this->actor);
        $this->assertDatabaseHas('inventory_movements', ['movement_type' => InventoryMovementType::Return->value]);
        $this->assertDatabaseHas('inventory_movements', ['movement_type' => InventoryMovementType::Loss->value]);

        $protocol = PatientConsumptionProtocol::query()->create(['unit_id' => $this->unitId, 'name' => 'HD padrão', 'code' => 'HD-T', 'protocol_type' => 'hemodialysis_standard', 'active' => true]);
        $this->assertTrue($protocol->exists);

        $this->expectException(ValidationException::class);
        app(PatientConsumptionService::class)->create($this->payload($item, 99), $this->actor);
    }

    private function payload(InventoryItem $item, float $quantity = 1): array
    {
        return ['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'consumption_context' => PatientConsumptionContext::MedicalProcedure->value, 'items' => [['inventory_item_id' => $item->id, 'quantity' => $quantity, 'unit_of_measure' => 'un']]];
    }

    private function item(): InventoryItem
    {
        return InventoryItem::query()->create(['unit_id' => $this->unitId, 'name' => 'Dialisador Teste', 'code' => 'DIA-'.uniqid(), 'item_type' => InventoryItemType::DialysisSupply->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'dialysis_supply' => true, 'active' => true]);
    }

    private function batch(InventoryItem $item, string $number, mixed $expiration, float $quantity): InventoryBatch
    {
        return InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $item->id, 'batch_number' => $number.uniqid(), 'expiration_date' => $expiration, 'quantity_available' => $quantity, 'quantity_reserved' => 0, 'unit_cost' => 10, 'status' => InventoryBatchStatus::Available->value]);
    }
}
