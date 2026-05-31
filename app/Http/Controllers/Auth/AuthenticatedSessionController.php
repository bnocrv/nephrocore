<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Security\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthenticationService $authenticationService): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        if (! $authenticationService->login($request->validated(), $request)) {
            $request->hitRateLimiter();

            return back()->withErrors(['email' => 'Credenciais invalidas ou usuario inativo.'])->onlyInput('email');
        }

        $request->clearRateLimiter();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        app(AuthenticationService::class)->logout($request);

        return redirect()->route('login')->with('status', 'Sessão encerrada com segurança.');
    }
}
