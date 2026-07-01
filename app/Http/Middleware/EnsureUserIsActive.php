<?php

namespace App\Http\Middleware;

use App\Modules\Compliance\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->active_for_auth) {
            $this->auditLogger->blocked('auth.inactive_access_attempt', $request->user(), [], $request);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Seu usuario esta inativo. Procure o administrador.',
            ]);
        }

        return $next($request);
    }
}
