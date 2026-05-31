<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationPreferenceController extends Controller
{
    public function edit(Request $request, NotificationService $notifications): View
    {
        abort_unless($request->user()->hasPermission('notifications.preferences.update'), 403);

        return view('profile.notifications', [
            'preferences' => $notifications->preferences($request->user()),
        ]);
    }

    public function update(UpdateNotificationPreferencesRequest $request, NotificationService $notifications): RedirectResponse
    {
        $notifications->updatePreferences($request->user(), $request->validated());

        return back()->with('success', 'Preferências de notificação atualizadas.');
    }
}
