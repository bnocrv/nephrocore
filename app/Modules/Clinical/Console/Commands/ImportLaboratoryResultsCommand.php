<?php

namespace App\Modules\Clinical\Console\Commands;

use App\Models\User;
use App\Modules\Clinical\Services\LaboratoryResultImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportLaboratoryResultsCommand extends Command
{
    protected $signature = 'clinical:import-lab-results {path : Caminho do CSV ou JSON/FHIR} {--format=csv : csv ou fhir} {--actor= : E-mail do usuário responsável pela importação}';

    protected $description = 'Importa resultados laboratoriais via CSV simples ou JSON FHIR DiagnosticReport/Bundle.';

    public function handle(LaboratoryResultImportService $importer): int
    {
        $path = (string) $this->argument('path');
        $actor = $this->actor();
        $format = strtolower((string) $this->option('format'));

        $summary = match ($format) {
            'csv' => $importer->importCsv($path, $actor),
            'fhir', 'json' => $importer->importFhirDiagnosticReport(json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR), $actor),
            default => null,
        };

        if (! $summary) {
            $this->error('Formato inválido. Use csv ou fhir.');

            return self::FAILURE;
        }

        $this->info("Importados: {$summary['imported']} / Ignorados: {$summary['skipped']}");
        foreach ($summary['errors'] as $error) {
            $this->warn('Linha '.$error['line'].': '.$error['message']);
        }

        return $summary['skipped'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function actor(): User
    {
        $email = (string) ($this->option('actor') ?: config('services.laboratory.default_actor_email'));

        return User::query()->where('email', $email)->first()
            ?? User::query()->where('is_active', true)->orderBy('id')->firstOrFail();
    }
}
