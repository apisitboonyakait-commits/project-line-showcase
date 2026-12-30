<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Room;

class RoomPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function create(mixed $user): bool
    {
        return $user instanceof Admin;
    }

    public function update(mixed $user, Room $room): bool
    {
        return $user instanceof Admin;
    }

    public function delete(mixed $user, Room $room): bool
    {
        return $user instanceof Admin;
    }

    public function manageUnits(mixed $user): bool
    {
        return $user instanceof Admin;
    }
}
