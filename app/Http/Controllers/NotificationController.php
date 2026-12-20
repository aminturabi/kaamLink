<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 6 — Communication & Notifications.
 *
 * Notification centre (database channel only). A user sees only their
 * own notifications — every query is scoped to the logged-in user, so
 * a notification can never leak to the wrong user.
 */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DatabaseNotification $n) => $this->toArray($n));

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Mark one notification read. Only the owner's notification can be marked. */
    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return back();
    }

    /** Mark all of the user's notifications read. */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'kind' => $data['kind'] ?? 'unknown',
            'title_key' => $data['title_key'] ?? 'notifications.generic_title',
            'body_key' => $data['body_key'] ?? 'notifications.generic_body',
            'params' => $data['params'] ?? [],
            'target_type' => $data['target_type'] ?? null,
            'target_id' => $data['target_id'] ?? null,
            'booking_number' => $data['booking_number'] ?? null,
            'request_number' => $data['request_number'] ?? null,
            'read_at' => $notification->read_at?->toDateTimeString(),
            'created_at' => $notification->created_at?->toDateTimeString(),
        ];
    }
}
