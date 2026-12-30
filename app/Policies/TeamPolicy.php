<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function view(User $user, Team $team): bool
    {
        return $team->owner_id === $user->id
            || $team->members()->where('users.id', $user->id)->exists()
            || $user->isSuperadmin();
    }

    public function manage(User $user, Team $team): bool
    {
        if ($team->owner_id === $user->id || $user->isSuperadmin()) {
            return true;
        }

        return $team->members()
            ->where('users.id', $user->id)
            ->wherePivot('role', 'maintainer')
            ->exists();
    }

    public function delete(User $user, Team $team): bool
    {
        return $team->owner_id === $user->id || $user->isSuperadmin();
    }
}
