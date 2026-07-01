<?php

namespace App\Modules\Core\Console\Commands;

use App\Modules\Core\Services\SystemHealthService;
use App\Modules\Core\Services\SystemMetricsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class NephroCoreSystemCheckCommand extends Command
{
    protected $signature = 'nephrocore:system-check {--json : Exibe o resultado em JSON}';

    protected $description = 'Valida ambiente, storage, banco, cache, fila e módulos essenciais do NephroCore.';

    public function handle(SystemHealthService $health, SystemMetricsService $metrics): int
    {
        $payload = $metrics->snapshot();
        $modules = collect([
            'users', 'audit_logs', 'units', 'patients', 'hemodialysis_sessions',
            'inventory_items', 'pharmacy_dispensations', 'financial_transactions',
            'sus_billings', 'insurance_billing_batches', 'financial_report_runs',
        ])->mapWithKeys(fn (string $table): array => [$table => Schema::hasTable($table)]);
        $payload['modules'] = $modules;

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->components->info('NephroCore enterprise system check');
            $this->table(['Verificação', 'Status'], collect($payload['health']['checks'])->map(fn (array $check, string $name): array => [$name, $check['status']])->values()->all());
            $this->table(['Módulo', 'Tabela'], $modules->map(fn (bool $exists, string $table): array => [$table, $exists ? 'ok' : 'ausente'])->values()->all());
            $this->line('Usuários ativos: '.$payload['users']['active']);
            $this->line('Sessões ativas: '.$payload['sessions']['active']);
            $this->line('Jobs falhos: '.$payload['queue']['failed_jobs']);
        }

        return $payload['health']['status'] === 'ok' && $modules->every(fn (bool $exists): bool => $exists) ? self::SUCCESS : self::FAILURE;
    }
}
