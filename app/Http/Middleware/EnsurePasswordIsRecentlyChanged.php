<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsRecentlyChanged
{
    /**
     * Prepared enterprise password-age guard.
     *
     * AUTH_PASSWORD_MAX_AGE_DAYS can be enabled later without changing route
     * structure. When unset, this middleware only keeps the contract ready.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $maxAgeDays = env('AUTH_PASSWORD_MAX_AGE_DAYS');
        $user = $request->user();

        if ($maxAgeDays && $user?->password_changed_at?->lt(now()->subDays((int) $maxAgeDays))) {
            $user->forceFill(['must_change_password' => true])->save();

            return redirect()->route('password.force.edit');
        }

        return $next($request);
    }
}
