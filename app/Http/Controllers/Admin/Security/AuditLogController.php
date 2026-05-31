<?php

namespace App\Http\Controllers\Admin\Security;

use App\Http\Controllers\Controller;
use App\Models\Audit\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($request->string('action')->toString(), fn ($query, string $action) => $query->where('action', 'like', "%{$action}%"))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.security.audit-logs.index', [
            'logs' => $logs,
            'action' => $request->string('action')->toString(),
        ]);
    }
}
