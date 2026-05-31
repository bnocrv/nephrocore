<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Unit;
use App\Modules\Core\Enums\NotificationCategory;
use App\Modules\Core\Enums\NotificationSeverity;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationService $notifications): View
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        return view('pages.notifications.index', [
            'notifications' => $notifications->paginated($request->user(), $request->only(['category', 'severity', 'status', 'search'])),
            'categories' => NotificationCategory::cases(),
            'severities' => NotificationSeverity::cases(),
            'filters' => $request->only(['category', 'severity', 'status', 'search']),
        ]);
    }

    public function show(Request $request, DatabaseNotification $notification, NotificationService $notifications): View
    {
        abort_unless($request->user()->hasPermission('notifications.view') && (int) $notification->notifiable_id === (int) $request->user()->id, 403);

        $notifications->markAsRead($request->user(), $notification->id);

        return view('pages.notifications.show', [
            'notification' => $notification->refresh(),
            'unit' => ! empty($notification->data['unit_id']) ? Unit::query()->find($notification->data['unit_id']) : null,
        ]);
    }

    public function markAsRead(Request $request, string $notification, NotificationService $notifications): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        $notifications->markAsRead($request->user(), $notification);

        return back()->with('success', 'Notificação marcada como lida.');
    }

    public function markAllAsRead(Request $request, NotificationService $notifications): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        $count = $notifications->markAllAsRead($request->user());

        return back()->with('success', "{$count} notificações marcadas como lidas.");
    }
}
