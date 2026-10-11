<?php

namespace App\Policies;

use App\Models\Building;
use App\Models\User;

class BuildingPolicy
{
    /**
     * Admins can perform any action; other roles can only view.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Building $building): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Building $building): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Building $building): bool
    {
        return $user->role === 'admin';
    }

    public function verify(User $user, Building $building): bool
    {
        return $user->role === 'admin';
    }
}
