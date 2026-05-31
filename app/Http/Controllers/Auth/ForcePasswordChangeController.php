<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForcePasswordChangeRequest;
use App\Services\Security\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    public function edit(): View
    {
        return view('auth.force-password-change');
    }

    public function update(ForcePasswordChangeRequest $request, AuthenticationService $authenticationService): RedirectResponse
    {
        $authenticationService->changePassword(
            $request->user(),
            $request->validated('password'),
            $request
        );

        return redirect()->route('home')->with('status', 'Senha atualizada com segurança.');
    }
}
