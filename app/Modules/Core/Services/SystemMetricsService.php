<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Services\Security\SessionManagementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemMetricsService
{
    public function __construct(
        private readonly SessionManagementService $sessions,
        private readonly SystemHealthService $health,
    ) {}

    public function snapshot(): array
    {
        return [
            'health' => $this->health->check(),
            'users' => [
                'total' => User::query()->count(),
                'active' => User::query()->active()->count(),
            ],
            'sessions' => ['active' => $this->sessions->countActiveSessions()],
            'queue' => [
                'driver' => config('queue.default'),
                'pending_jobs' => $this->tableCount('jobs'),
                'failed_jobs' => $this->tableCount('failed_jobs'),
                'status' => 'prepared',
            ],
            'runtime' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'average_response_time_ms' => 'prepared',
            ],
            'storage' => [
                'private_disk' => config('filesystems.default'),
                'free_space_mb' => $this->freeStorageSpace(),
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    private function tableCount(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function freeStorageSpace(): ?float
    {
        $bytes = @disk_free_space(storage_path());

        return $bytes === false ? null : round($bytes / 1024 / 1024, 2);
    }
}
