<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Booking;

class BookingPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function view(mixed $user, Booking $booking): bool
    {
        return $user instanceof Admin;
    }

    public function create(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function update(mixed $user, Booking $booking): bool
    {
        return $user instanceof Admin;
    }

    public function move(mixed $user, Booking $booking): bool
    {
        return $user instanceof Admin;
    }

    public function manageBlock(mixed $user): bool
    {
        return $user instanceof Admin;
    }
}
