<?php

namespace App\Modules\Clinical\Http\Controllers\PatientPortal;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Services\PatientPortalAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientPortalAuthController extends Controller
{
    public function login(): View
    {
        return view('patient-portal.auth.login');
    }

    public function authenticate(Request $request, PatientPortalAuthService $auth): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['nullable', 'boolean']]);
        $auth->login($credentials, $request);

        return redirect()->route('patient-portal.dashboard');
    }

    public function logout(Request $request, PatientPortalAuthService $auth): RedirectResponse
    {
        $auth->logout($request);

        return redirect()->route('patient-portal.login')->with('success', 'Sessão encerrada.');
    }

    public function forgotPassword(): View
    {
        return view('patient-portal.auth.forgot-password');
    }

    public function sendResetLink(Request $request, PatientPortalAuthService $auth): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $auth->sendResetLink($data['email'], $request);

        return back()->with('success', 'Se a conta existir e estiver ativa, enviaremos as instruções de recuperação.');
    }

    public function resetPassword(string $token): View
    {
        return view('patient-portal.auth.reset-password', ['token' => $token]);
    }

    public function updatePassword(Request $request, PatientPortalAuthService $auth): RedirectResponse
    {
        $auth->resetPassword($request->validate($auth->resetPasswordRules()), $request);

        return redirect()->route('patient-portal.login')->with('success', 'Senha redefinida. Entre com sua nova senha.');
    }
}
