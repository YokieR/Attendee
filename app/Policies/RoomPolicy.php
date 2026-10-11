<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    /**
     * Admins can perform any action; other roles can only view.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Room $room): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Room $room): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->role === 'admin';
    }

    public function verify(User $user, Room $room): bool
    {
        return $user->role === 'admin';
    }
}
