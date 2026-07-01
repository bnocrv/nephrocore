<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Enums\InventoryTraceReportType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use App\Modules\Inventory\Services\InventoryBatchTraceReportService;
use App\Modules\Inventory\Services\InventoryBatchTraceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class InventoryTraceabilitySeeder extends Seeder
{
    public function run(): void
    {
        if (! Unit::query()->exists()) {
            $data = ['name' => 'Unidade Rastreabilidade', 'created_at' => now(), 'updated_at' => now()];
            if (Schema::hasColumn('units', 'is_active')) {
                $data['is_active'] = true;
            }
            if (Schema::hasColumn('units', 'active')) {
                $data['active'] = true;
            }
            Unit::query()->create($data);
        }

        $this->call(InventorySeeder::class);

        $unit = Unit::query()->first();
        if (! $unit) {
            return;
        }

        $actor = User::query()->where('role', 'master')->first()
            ?? User::query()->first()
            ?? User::query()->create([
                'first_name' => 'Seeder',
                'last_name' => 'Traceability',
                'email' => 'traceability@nephrocore.local',
                'password' => bcrypt('ChangeMe123!'),
                'role' => 'master',
                'active' => true,
                'is_active' => true,
                'must_change_password' => false,
                'password_changed_at' => now(),
            ]);

        $trace = app(InventoryBatchTraceService::class);
        InventoryBatch::query()->with('item')->where('unit_id', $unit->id)->limit(8)->get()->each(function (InventoryBatch $batch) use ($trace, $actor): void {
            if (! $batch->traceEvents()->exists()) {
                $trace->register($batch, InventoryBatchTraceEventType::Received, ['quantity' => $batch->quantity_available, 'description' => 'Carga inicial rastreável'], $actor);
            }
        });

        $batch = InventoryBatch::query()->where('unit_id', $unit->id)->where('quantity_available', '>', 0)->first();
        if (! $batch) {
            return;
        }

        $recall = InventoryBatchRecall::query()->firstOrCreate(
            ['unit_id' => $unit->id, 'recall_number' => 'ANVISA-DEMO-001'],
            ['title' => 'Alerta sanitário demonstrativo', 'description' => 'Lote acompanhado para validação de rastreabilidade enterprise.', 'recall_type' => InventoryBatchRecallType::AnvisaAlert->value, 'severity' => InventoryBatchRecallSeverity::High->value, 'status' => InventoryBatchRecallStatus::Open->value, 'issued_at' => now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]
        );

        app(InventoryBatchRecallService::class)->addBatch($recall, $batch, $actor);
        app(InventoryBatchTraceReportService::class)->generate(['unit_id' => $unit->id, 'batch_id' => $batch->id, 'report_type' => InventoryTraceReportType::BatchFullTrace->value, 'title' => 'Dossiê sanitário '.$batch->batch_number], $actor);
    }
}
