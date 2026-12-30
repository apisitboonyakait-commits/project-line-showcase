<?php

use App\Services\Booking\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:expire-holds', function (BookingService $bookingService): void {
    $count = $bookingService->expireOverduePendingBookings();
    $this->info("Released {$count} expired booking hold(s).");
})->purpose('ยกเลิกใบจองรอยืนยันที่เกินเวลา expires_at และยังไม่แนบสลิปเพื่อคืนห้องว่าง');

Schedule::command('bookings:expire-holds')
    ->everyFiveMinutes()
    ->withoutOverlapping();
