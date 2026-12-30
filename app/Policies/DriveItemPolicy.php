<?php

namespace App\Policies;

use App\Enums\SharePermission;
use App\Models\DriveItem;
use App\Models\User;
use App\Services\PermissionResolverService;

class DriveItemPolicy
{
    public function __construct(private readonly PermissionResolverService $resolver)
    {
    }

    public function view(?User $user, DriveItem $item): bool
    {
        if ($user?->isSuperadmin()) {
            return true;
        }

        return $this->resolver->allows($user, $item, SharePermission::Viewer);
    }

    public function comment(User $user, DriveItem $item): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        return $this->resolver->allows($user, $item, SharePermission::Commenter);
    }

    public function update(User $user, DriveItem $item): bool
    {
        return $this->resolver->allows($user, $item, SharePermission::Editor);
    }

    public function delete(User $user, DriveItem $item): bool
    {
        return $this->resolver->allows($user, $item, SharePermission::Editor);
    }

    public function share(User $user, DriveItem $item): bool
    {
        return $this->resolver->allows($user, $item, SharePermission::Owner);
    }

    public function forceDelete(User $user, DriveItem $item): bool
    {
        return $item->owner_id === $user->id || $user->isSuperadmin();
    }

    public function restore(User $user, DriveItem $item): bool
    {
        return $item->owner_id === $user->id || $user->isSuperadmin();
    }
}
