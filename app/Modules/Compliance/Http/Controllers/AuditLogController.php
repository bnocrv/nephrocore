<?php

namespace App\Modules\Compliance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Models\AuditLog;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\AuditLogQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogQueryService $queryService, AuditLogger $auditLogger): View
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403);

        $auditLogger->success('compliance.audit_logs_viewed', $request->user(), $request->only(['module', 'action', 'severity', 'status']), $request);

        return view('pages.compliance.audit-logs.index', [
            'logs' => $queryService->paginate($request->only(['search', 'user_id', 'module', 'action', 'severity', 'status', 'from', 'to', 'ip_address'])),
            'filters' => $request->only(['search', 'user_id', 'module', 'action', 'severity', 'status', 'from', 'to', 'ip_address']),
        ]);
    }

    public function show(Request $request, AuditLog $auditLog): View
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403);

        return view('pages.compliance.audit-logs.show', [
            'auditLog' => $auditLog->load('user'),
        ]);
    }

    public function export(Request $request, AuditLogQueryService $queryService): StreamedResponse
    {
        abort_unless($request->user()?->hasPermission('audit.export'), 403);

        app(AuditLogger::class)->success('compliance.audit_logs_exported', $request->user(), $request->only(['module', 'severity', 'status']), $request);

        return $queryService->exportCsv($request->only(['search', 'user_id', 'module', 'action', 'severity', 'status', 'from', 'to', 'ip_address']));
    }
}
