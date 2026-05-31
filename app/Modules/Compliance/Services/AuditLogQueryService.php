<?php

namespace App\Modules\Compliance\Services;

use App\Modules\Compliance\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogQueryService
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with('user')
            ->recent()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function exportCsv(array $filters = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['data', 'usuario', 'modulo', 'acao', 'severidade', 'status', 'ip', 'descricao']);

            $this->query($filters)->with('user')->recent()->chunk(500, function ($logs) use ($out): void {
                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->occurred_at?->format('Y-m-d H:i:s'),
                        $log->user?->email,
                        $log->module,
                        $log->action,
                        $log->severity,
                        $log->status,
                        $log->ip_address,
                        $log->description,
                    ]);
                }
            });

            fclose($out);
        }, 'nephrocore-audit-logs.csv', ['Content-Type' => 'text/csv']);
    }

    public function query(array $filters)
    {
        return AuditLog::query()
            ->byUser($filters['user_id'] ?? null)
            ->byModule($filters['module'] ?? null)
            ->byAction($filters['action'] ?? null)
            ->bySeverity($filters['severity'] ?? null)
            ->byStatus($filters['status'] ?? null)
            ->betweenDates($filters['from'] ?? null, $filters['to'] ?? null)
            ->when($filters['ip_address'] ?? null, fn ($query, $ip) => $query->where('ip_address', 'like', "%{$ip}%"))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('event', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query->where('email', 'like', "%{$search}%"));
                });
            });
    }
}
