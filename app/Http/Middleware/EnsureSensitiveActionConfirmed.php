<?php

namespace App\Http\Middleware;

use App\Modules\Compliance\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSensitiveActionConfirmed
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('nephrocore.security.require_password_confirmation')) {
            return $next($request);
        }

        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if ($confirmedAt >= now()->subMinutes(30)->getTimestamp()) {
            $this->auditLogger->success('security.sensitive_action_confirmed', $request->user(), [
                'route' => $request->route()?->getName(),
            ], $request);

            return $next($request);
        }

        $this->auditLogger->blocked('security.sensitive_action_blocked', $request->user(), [
            'route' => $request->route()?->getName(),
        ], $request);

        return redirect()->route('password.confirm')->with('status', 'Confirme sua senha para concluir esta ação administrativa sensível.');
    }
}
