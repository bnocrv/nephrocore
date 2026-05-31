<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request, AuditLogService $auditLogService): RedirectResponse
    {
        $status = Password::sendResetLink($request->validated());

        $auditLogService->record('auth.password_reset_requested', null, [], [
            'email' => $request->validated('email'),
            'status' => $status,
        ], $request);

        return back()->with('status', __($status));
    }
}
