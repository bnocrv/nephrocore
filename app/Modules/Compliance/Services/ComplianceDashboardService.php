<?php

namespace App\Modules\Compliance\Services;

use App\Modules\Compliance\Models\AuditLog;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use App\Modules\Compliance\Models\SignedDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ComplianceDashboardService
{
    public function dashboard(): array
    {
        return [
            'criticalLast24h' => AuditLog::query()->critical()->where('occurred_at', '>=', now()->subDay())->count(),
            'recentLogins' => AuditLog::query()->where('event', 'auth.login')->with('user')->recent()->limit(8)->get(),
            'blockedActions' => AuditLog::query()->where('status', 'blocked')->where('occurred_at', '>=', now()->subDay())->count(),
            'adminChanges' => AuditLog::query()->whereIn('module', ['users', 'security', 'rbac'])->where('occurred_at', '>=', now()->subDay())->count(),
            'topUsers' => $this->topUsers(),
            'recentIps' => AuditLog::query()->select('ip_address', DB::raw('count(*) as total'))->whereNotNull('ip_address')->groupBy('ip_address')->orderByDesc('total')->limit(8)->get(),
            'severitySummary' => AuditLog::query()->select('severity', DB::raw('count(*) as total'))->groupBy('severity')->pluck('total', 'severity'),
            'latestEvents' => AuditLog::query()->with('user')->recent()->limit(8)->get(),
            'signaturePending' => DigitalSignatureRequest::query()->forCurrentUnit()->pending()->count(),
            'signatureSigned' => DigitalSignatureRequest::query()->forCurrentUnit()->signed()->count(),
            'signatureRejected' => DigitalSignatureRequest::query()->forCurrentUnit()->rejected()->count(),
            'signedDocuments' => SignedDocument::query()->forCurrentUnit()->count(),
        ];
    }

    private function topUsers(): Collection
    {
        return AuditLog::query()
            ->select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->with('user')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
    }
}
