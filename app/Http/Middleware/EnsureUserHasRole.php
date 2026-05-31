<?php

namespace App\Http\Middleware;

use Closure;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()?->hasAnyRole($roles)) {
            $this->auditLogger->blocked('access.role_denied', $request->user(), [
                'roles' => $roles,
                'route' => $request->route()?->getName(),
            ], $request);

            abort(403, 'Perfil sem permissao para acessar este recurso.');
        }

        return $next($request);
    }
}
