<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    public function poll(): JsonResponse
    {
        $unreadCount = AdminNotification::query()->unread()->count();
        $items = AdminNotification::query()
            ->select(['id', 'title', 'message', 'is_read', 'created_at'])
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (AdminNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'is_read' => (bool) $n->is_read,
                'created_human' => $n->created_at?->diffForHumans() ?? '',
                'open_url' => route('admin.notifications.open', $n),
            ])
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $items,
        ]);
    }

    public function open(AdminNotification $notification): RedirectResponse
    {
        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return redirect()->route('admin.bookings.index', [
            'open_booking' => $notification->booking_id,
        ]);
    }

    public function markAllRead(): RedirectResponse
    {
        AdminNotification::query()
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('status', 'ทำเครื่องหมายอ่านการแจ้งเตือนทั้งหมดแล้ว');
    }
}
