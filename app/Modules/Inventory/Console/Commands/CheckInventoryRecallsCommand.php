<?php

namespace App\Modules\Inventory\Console\Commands;

use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Services\InventoryRecallControlService;
use Illuminate\Console\Command;

class CheckInventoryRecallsCommand extends Command
{
    protected $signature = 'inventory:check-recalls';

    protected $description = 'Sincroniza alertas e bloqueios sanitários de recalls abertos.';

    public function handle(InventoryRecallControlService $service): int
    {
        $stats = ['alerts' => 0, 'blocked' => 0];
        InventoryBatchRecall::query()->open()->with('recallItems')->chunkById(50, function ($recalls) use ($service, &$stats): void {
            foreach ($recalls as $recall) {
                $result = $service->syncRecall($recall);
                $stats['alerts'] += $result['alerts'];
                $stats['blocked'] += $result['blocked'];
            }
        });
        $this->info("Alertas de recall: {$stats['alerts']}; bloqueios: {$stats['blocked']}.");

        return self::SUCCESS;
    }
}
