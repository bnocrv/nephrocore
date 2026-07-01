<?php

namespace App\Modules\Core\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProductionReadinessService
{
    public function checks(): array
    {
        return [
            'app_key' => $this->check(filled(config('app.key')), 'APP_KEY configurada'),
            'debug_disabled' => $this->check(! config('app.debug'), 'APP_DEBUG desativado em produção'),
            'https_url' => $this->check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL usando HTTPS'),
            'database' => $this->check($this->databaseOk(), 'Banco respondendo'),
            'queue_tables' => $this->check(Schema::hasTable('jobs') && Schema::hasTable('failed_jobs'), 'Tabelas de fila prontas'),
            'private_storage' => $this->check($this->storageOk(), 'Storage privado gravável'),
            'tdms_token' => $this->check(filled(config('services.tdms.token')), 'Token TDMS configurado'),
            'signature_driver' => $this->check($this->signatureReady(), 'Assinatura local/certificado ou stub controlado configurado'),
            'backup_command' => $this->check($this->backupCommandAvailable(), 'Comando de backup disponível'),
            'cache_driver' => $this->check(config('cache.default') !== 'array', 'Cache persistente configurado'),
            'session_secure' => $this->check((bool) config('session.secure'), 'Cookie de sessão seguro'),
        ];
    }

    public function summary(): array
    {
        $checks = $this->checks();
        $failed = collect($checks)->filter(fn (array $check): bool => ! $check['ok']);

        return [
            'ready' => $failed->isEmpty(),
            'failed' => $failed->keys()->values()->all(),
            'checks' => $checks,
        ];
    }

    private function check(bool $ok, string $label): array
    {
        return ['ok' => $ok, 'label' => $label];
    }

    private function databaseOk(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function storageOk(): bool
    {
        try {
            $path = 'readiness/.probe';
            Storage::disk('local')->put($path, now()->toIso8601String());
            Storage::disk('local')->delete($path);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function signatureReady(): bool
    {
        if (config('services.digital_signature.icp_provider_enabled')) {
            return is_file((string) config('services.digital_signature.certificate_path'))
                && is_file((string) config('services.digital_signature.private_key_path'));
        }

        return true;
    }

    private function backupCommandAvailable(): bool
    {
        return collect(Artisan::all())->has('backup:run') || is_file(base_path('scripts/backup.sh'));
    }
}
