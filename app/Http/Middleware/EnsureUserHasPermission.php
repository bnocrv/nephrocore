<?php

namespace App\Http\Middleware;

use Closure;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->hasPermission($permission)) {
            $this->auditLogger->blocked('access.permission_denied', $request->user(), [
                'permission' => $permission,
                'route' => $request->route()?->getName(),
            ], $request);

            abort(403, 'Usuario sem permissao para acessar este recurso.');
        }

        return $next($request);
    }
}
