<?php

namespace App\Modules\Core\Console\Commands;

use App\Modules\Core\Services\ProductionReadinessService;
use Illuminate\Console\Command;

class ProductionReadinessCommand extends Command
{
    protected $signature = 'nephrocore:production-check {--json : Exibe o resultado em JSON}';

    protected $description = 'Audita requisitos mínimos para execução do NephroCore em produção.';

    public function handle(ProductionReadinessService $readiness): int
    {
        $summary = $readiness->summary();

        if ($this->option('json')) {
            $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->components->info('NephroCore production readiness');
            $this->table(['Item', 'Status', 'Descrição'], collect($summary['checks'])->map(fn (array $check, string $key): array => [$key, $check['ok'] ? 'ok' : 'pendente', $check['label']])->values()->all());
        }

        return $summary['ready'] ? self::SUCCESS : self::FAILURE;
    }
}
