<?php

namespace App\Http\Middleware;

use App\Modules\Compliance\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessModule
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        if ($module === 'compliance' && $this->canAccessComplianceSubRoute($request)) {
            return $next($request);
        }

        if (! $request->user()?->canAccessModule($module)) {
            $this->auditLogger->blocked('access.module_denied', $request->user(), [
                'module' => $module,
                'route' => $request->route()?->getName(),
            ], $request);

            abort(403, 'Seu perfil nao possui acesso a este modulo.');
        }

        return $next($request);
    }

    private function canAccessComplianceSubRoute(Request $request): bool
    {
        $user = $request->user();
        $routeName = (string) $request->route()?->getName();

        return match (true) {
            str_starts_with($routeName, 'compliance.digital-signatures.') => $user?->hasPermission('digital_signatures.view') || $user?->hasPermission('digital_signatures.prepare') || $user?->hasPermission('digital_signatures.sign'),
            str_starts_with($routeName, 'compliance.signed-documents.') => $user?->hasPermission('signed_documents.view') || $user?->hasPermission('signed_documents.download'),
            default => false,
        };
    }
}
