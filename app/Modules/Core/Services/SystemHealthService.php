<?php

namespace App\Modules\Core\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemHealthService
{
    public function check(): array
    {
        $checks = [
            'database' => $this->attempt(fn () => DB::connection()->getPdo() !== null),
            'cache' => $this->attempt(function (): bool {
                $key = 'nephrocore:health:'.str()->uuid();
                Cache::put($key, 'ok', 10);
                $healthy = Cache::get($key) === 'ok';
                Cache::forget($key);

                return $healthy;
            }),
            'private_storage' => $this->attempt(function (): bool {
                $path = '.health-check-'.str()->uuid();
                Storage::disk('local')->put($path, 'ok');
                $healthy = Storage::disk('local')->get($path) === 'ok';
                Storage::disk('local')->delete($path);

                return $healthy;
            }),
            'queue' => [
                'status' => config('queue.default') ? 'prepared' : 'unavailable',
                'driver' => config('queue.default'),
            ],
        ];

        $available = collect($checks)->every(fn (array $check): bool => in_array($check['status'], ['ok', 'prepared'], true));

        return [
            'application' => config('app.name', 'NephroCore'),
            'status' => $available ? 'ok' : 'degraded',
            'environment' => app()->environment(),
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    private function attempt(callable $callback): array
    {
        try {
            return ['status' => $callback() ? 'ok' : 'failed'];
        } catch (Throwable $exception) {
            report($exception);

            return ['status' => 'failed'];
        }
    }
}
