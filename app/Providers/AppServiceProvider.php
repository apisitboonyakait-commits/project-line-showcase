<?php

namespace App\Providers;

use App\Models\AdminNotification;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Room;
use App\Policies\BookingPaymentPolicy;
use App\Policies\BookingPolicy;
use App\Policies\RoomPolicy;
use App\Support\SchemaCheck;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(BookingPayment::class, BookingPaymentPolicy::class);
        Gate::policy(Room::class, RoomPolicy::class);

        View::composer('components.sidebar', function ($view): void {
            if (! auth('admin')->check()) {
                return;
            }

            $pendingBookingsCount = SchemaCheck::hasTable('bookings')
                ? Booking::query()->where('booking_status', Booking::STATUS_PENDING)->count()
                : 0;

            $view->with('adminPendingBookingsCount', $pendingBookingsCount);
        });

        View::composer('components.header', function ($view): void {
            if (! auth('admin')->check()) {
                return;
            }

            $unreadCount = 0;
            $notifications = collect();

            if (SchemaCheck::hasTable('admin_notifications')) {
                $unreadCount = AdminNotification::query()->unread()->count();
                $notifications = AdminNotification::query()
                    ->select(['id', 'type', 'booking_id', 'title', 'message', 'is_read', 'created_at'])
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();
            }

            $view->with([
                'adminUnreadNotificationsCount' => $unreadCount,
                'adminNotifications' => $notifications,
            ]);
        });
    }
}
