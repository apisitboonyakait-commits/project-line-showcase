<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingPayment;

class BookingPaymentPolicy
{
    public function create(mixed $user, Booking $booking): bool
    {
        return $user instanceof Admin;
    }

    public function approve(mixed $user, BookingPayment $payment): bool
    {
        return $user instanceof Admin;
    }

    public function reject(mixed $user, BookingPayment $payment): bool
    {
        return $user instanceof Admin;
    }

    public function viewSlip(mixed $user, BookingPayment $payment): bool
    {
        return $user instanceof Admin;
    }
}
