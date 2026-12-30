<?php

namespace App\Services;

use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\User;

class PermissionResolverService
{
    /** @var array<string, ?SharePermission> */
    private array $cache = [];

    public function resolve(?User $user, DriveItem $item, ?string $publicToken = null): ?SharePermission
    {
        $cacheKey = ($user?->id ?? 'guest') . ':' . $item->id . ':' . ($publicToken ?? '');

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        $permission = null;

        if ($user) {
            if ($item->owner_id === $user->id) {
                return $this->cache[$cacheKey] = SharePermission::Owner;
            }

            $permission = $this->resolveForUserHierarchy($user, $item);
        }

        if ($publicToken) {
            $linkPermission = $this->resolvePublicTokenForHierarchy($publicToken, $item, $user);
            $permission = SharePermission::max($permission, $linkPermission);
        }

        return $this->cache[$cacheKey] = $permission;
    }

    private function resolveForUserHierarchy(User $user, DriveItem $item): ?SharePermission
    {
        $teamIds = $user->teams()->pluck('teams.id')->all();
        $email = strtolower($user->email);
        $best = null;

        $current = $item;
        $visited = [];

        while ($current && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;

            if ($current->owner_id === $user->id) {
                return SharePermission::Owner;
            }

            $shares = DriveShare::query()
                ->where('drive_item_id', $current->id)
                ->whereNull('revoked_at')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->where(function ($q) use ($user, $email, $teamIds) {
                    $q->where(function ($sub) use ($user, $email) {
                        $sub->where('share_type', ShareType::User)
                            ->where(function ($u) use ($user, $email) {
                                $u->where('grantee_user_id', $user->id)
                                    ->orWhereRaw('LOWER(grantee_email) = ?', [$email]);
                            });
                    });

                    if (! empty($teamIds)) {
                        $q->orWhere(function ($sub) use ($teamIds) {
                            $sub->where('share_type', ShareType::Team)
                                ->whereIn('team_id', $teamIds);
                        });
                    }
                })
                ->get();

            foreach ($shares as $share) {
                $best = SharePermission::max($best, $share->permission);

                if ($best === SharePermission::Owner) {
                    return $best;
                }
            }

            if (! $current->parent_id) {
                break;
            }

            $current = DriveItem::withTrashed()->find($current->parent_id);
        }

        return $best;
    }

    private function resolvePublicTokenForHierarchy(string $token, DriveItem $item, ?User $user): ?SharePermission
    {
        $share = DriveShare::query()
            ->where('share_type', ShareType::PublicLink)
            ->where('token', $token)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $share) {
            return null;
        }

        // Check if target item is the shared item itself or a descendant
        if (! $this->isSelfOrDescendant($item, $share->drive_item_id)) {
            return null;
        }

        $granted = $share->permission;

        // Anonymous users can view/download; commenting/editing requires authentication
        if (! $user && $granted->rank() > SharePermission::Viewer->rank()) {
            return SharePermission::Viewer;
        }

        return $granted;
    }

    public function isSelfOrDescendant(DriveItem $item, int $ancestorId): bool
    {
        $current = $item;
        $visited = [];

        while ($current && ! in_array($current->id, $visited, true)) {
            if ($current->id === $ancestorId) {
                return true;
            }
            $visited[] = $current->id;

            if (! $current->parent_id) {
                break;
            }
            $current = DriveItem::withTrashed()->find($current->parent_id);
        }

        return false;
    }

    public function allows(?User $user, DriveItem $item, SharePermission $required, ?string $publicToken = null): bool
    {
        if ($user?->isSuperadmin()) {
            return true;
        }

        if ($item->is_quarantined) {
            return false;
        }

        $resolved = $this->resolve($user, $item, $publicToken);

        return $resolved?->allows($required) ?? false;
    }
}
