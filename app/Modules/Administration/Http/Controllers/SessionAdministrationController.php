<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Services\Security\SessionManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionAdministrationController extends Controller
{
    public function index(Request $request, SessionManagementService $sessionManagementService): View
    {
        abort_unless($request->user()?->hasPermission('sessions.view'), 403);

        return view('pages.administration.sessions.index', [
            'sessions' => $sessionManagementService->activeSessions($request->only('search')),
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function destroy(Request $request, string $session, SessionManagementService $sessionManagementService, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('sessions.manage'), 403);

        $closed = $sessionManagementService->destroySession($session, $request->session()->getId());

        $auditLogger->log([
            'event' => 'security.session_destroyed',
            'auditable' => $request->user(),
            'status' => $closed ? 'success' : 'blocked',
            'severity' => $closed ? 'notice' : 'warning',
            'metadata' => ['target_session_id' => $session],
            'request' => $request,
        ]);

        return back()->with($closed ? 'status' : 'error', $closed
            ? 'Sessão encerrada com sucesso.'
            : 'A sessão atual foi preservada por segurança.');
    }
}
