<?php

namespace App\Http\Middleware;

use Closure;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessPanel
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Central panel-access guard for the enterprise web interface.
     *
     * RBAC will become granular in Prompt 4; today this guarantees that only
     * authenticated active users with an operational role enter the panel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active_for_auth || blank($user->role)) {
            $this->auditLogger->blocked('access.panel_denied', $user, [
                'reason' => 'inactive_or_without_role',
            ], $request);

            abort(403, 'Usuário sem acesso ao painel NephroCore.');
        }

        return $next($request);
    }
}
