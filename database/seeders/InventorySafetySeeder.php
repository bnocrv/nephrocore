<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use App\Modules\Inventory\Enums\InventoryDisposalReason;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use App\Modules\Inventory\Services\InventoryDisposalService;
use App\Modules\Inventory\Services\InventoryExpirationControlService;
use App\Modules\Inventory\Services\InventorySafetyBlockService;
use Illuminate\Database\Seeder;

class InventorySafetySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(InventorySeeder::class);
        $unit = Unit::query()->first();
        $actor = User::query()->where('role', 'master')->first() ?? User::query()->first();
        if (! $unit || ! $actor) {
            return;
        }

        $batches = InventoryBatch::query()->where('unit_id', $unit->id)->where('quantity_available', '>', 0)->oldest()->limit(3)->get();
        if ($batches->count() < 2) {
            return;
        }

        $expiring = $batches[0];
        $expiring->forceFill(['expiration_date' => today()->addDays(12), 'status' => 'available'])->save();

        $expired = $batches[1];
        $expired->forceFill(['expiration_date' => today()->subDays(3), 'status' => 'available'])->save();
        app(InventoryExpirationControlService::class)->scan($unit->id, $actor);

        $recallBatch = $batches[2] ?? $expiring;
        $recall = InventoryBatchRecall::query()->firstOrCreate(['unit_id' => $unit->id, 'recall_number' => 'ANVISA-SAFETY-052'], ['title' => 'Recall sanitário demonstrativo', 'description' => 'Demonstração controlada do prompt 52.', 'recall_type' => InventoryBatchRecallType::AnvisaAlert->value, 'severity' => InventoryBatchRecallSeverity::Critical->value, 'status' => InventoryBatchRecallStatus::Open->value, 'issued_at' => now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        app(InventoryBatchRecallService::class)->addBatch($recall, $recallBatch, $actor);

        app(InventorySafetyBlockService::class)->block($expiring, InventorySafetyBlockType::Quarantine, 'Quarentena sanitária demonstrativa', $actor);
        app(InventoryDisposalService::class)->dispose($expired->refresh(), min(1, (float) $expired->quantity_available), InventoryDisposalReason::Expired, $actor, data: ['notes' => 'Descarte demonstrativo de lote vencido']);
    }
}
