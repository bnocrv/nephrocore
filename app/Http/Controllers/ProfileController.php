<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Security\AuthenticationService;
use App\Services\Security\UserSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, UserSessionService $sessions): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'sessions' => $sessions->activeSessionsFor($request->user()),
            'timezones' => ['America/Sao_Paulo', 'UTC'],
            'locales' => ['pt_BR' => 'Português (Brasil)', 'en' => 'English'],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('status', 'Perfil atualizado com sucesso.');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuthenticationService $authenticationService): RedirectResponse
    {
        $authenticationService->changePassword($request->user(), $request->validated('password'), $request);

        return back()->with('status', 'Senha atualizada com segurança.');
    }

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        $user = $request->user();
        $path = $request->file('avatar')->store('avatars', 'public');

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceFill([
            'avatar' => $path,
            'updated_by' => $user->id,
        ])->save();

        return back()->with('status', 'Avatar atualizado com sucesso.');
    }
}
