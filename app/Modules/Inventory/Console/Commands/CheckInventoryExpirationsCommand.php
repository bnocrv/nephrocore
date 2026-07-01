<?php

namespace App\Modules\Inventory\Console\Commands;

use App\Modules\Inventory\Services\InventoryExpirationControlService;
use Illuminate\Console\Command;

class CheckInventoryExpirationsCommand extends Command
{
    protected $signature = 'inventory:check-expirations {--unit_id=}';

    protected $description = 'Varre lotes ativos, cria alertas de validade e bloqueia lotes vencidos.';

    public function handle(InventoryExpirationControlService $service): int
    {
        $stats = $service->scan($this->option('unit_id') ? (int) $this->option('unit_id') : null);
        $this->info("Lotes varridos: {$stats['scanned']}; alertas: {$stats['alerts']}; bloqueados: {$stats['blocked']}.");

        return self::SUCCESS;
    }
}
