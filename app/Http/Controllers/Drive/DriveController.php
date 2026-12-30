<?php

namespace App\Http\Controllers\Drive;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Http\Controllers\Controller;
use App\Models\DriveItem;
use App\Services\PermissionResolverService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriveController extends Controller
{
    public function index(Request $request, PermissionResolverService $resolver): Response
    {
        return $this->renderFolder($request, null, $resolver);
    }

    public function showFolder(Request $request, DriveItem $folder, PermissionResolverService $resolver): Response
    {
        abort_unless($folder->isFolder(), 404);
        abort_unless($resolver->allows($request->user(), $folder, SharePermission::Viewer), 403);

        return $this->renderFolder($request, $folder, $resolver);
    }

    private function renderFolder(Request $request, ?DriveItem $currentFolder, PermissionResolverService $resolver): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        // Pinned folders (max 3) shown only at Drive root
        $pinnedFolders = [];

        if (! $currentFolder && $filter === 'all' && $search === '') {
            $pinnedFolders = DriveItem::where('owner_id', $user->id)
                ->where('type', DriveItemType::Folder)
                ->where('is_pinned', true)
                ->orderBy('pinned_at')
                ->limit(config('nuvemvault.max_pinned_folders', 3))
                ->get()
                ->map(fn (DriveItem $item) => $this->serializeItem($item, $user, $resolver));
        }

        // Main listing query
        if ($filter === 'shared') {
            $teamIds = $user->teams()->pluck('teams.id')->all();
            $email = strtolower($user->email);

            $itemsQuery = DriveItem::query()
                ->where('owner_id', '!=', $user->id)
                ->whereHas('shares', function ($q) use ($user, $email, $teamIds) {
                    $q->whereNull('revoked_at')
                        ->where(function ($sub) use ($user, $email, $teamIds) {
                            $sub->where(function ($u) use ($user, $email) {
                                $u->where('share_type', ShareType::User)
                                    ->where(function ($inner) use ($user, $email) {
                                        $inner->where('grantee_user_id', $user->id)
                                            ->orWhereRaw('LOWER(grantee_email) = ?', [$email]);
                                    });
                            });

                            if (! empty($teamIds)) {
                                $sub->orWhere(function ($t) use ($teamIds) {
                                    $t->where('share_type', ShareType::Team)
                                        ->whereIn('team_id', $teamIds);
                                });
                            }
                        });
                });
        } elseif ($filter === 'recent') {
            $itemsQuery = DriveItem::where('owner_id', $user->id)
                ->orderByDesc('updated_at')
                ->limit(50);
        } else {
            $itemsQuery = DriveItem::query();

            if ($currentFolder) {
                $itemsQuery->where('parent_id', $currentFolder->id);
            } else {
                $itemsQuery->where('owner_id', $user->id)->whereNull('parent_id');
            }
        }

        if ($search !== '') {
            $itemsQuery->where('name', 'like', '%' . $search . '%');
        }

        $items = $itemsQuery
            ->with(['owner:id,name,email', 'target', 'shares'])
            ->withCount('comments')
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 WHEN type = 'symlink' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get()
            ->map(fn (DriveItem $item) => $this->serializeItem($item, $user, $resolver));

        $breadcrumbs = $this->buildBreadcrumbs($currentFolder, $user, $resolver);
        $currentPermission = $currentFolder
            ? ($resolver->resolve($user, $currentFolder)?->value ?? 'viewer')
            : 'owner';

        return Inertia::render('Drive/Index', [
            'currentFolder' => $currentFolder ? $this->serializeItem($currentFolder, $user, $resolver) : null,
            'currentPermission' => $currentPermission,
            'breadcrumbs' => $breadcrumbs,
            'pinnedFolders' => $pinnedFolders,
            'items' => $items,
            'filter' => $filter,
            'search' => $search,
            'teams' => $user->ownedTeams()->withCount('members')->get(['id', 'name']),
        ]);
    }

    private function buildBreadcrumbs(?DriveItem $folder, $user, PermissionResolverService $resolver): array
    {
        $trail = [];
        $current = $folder;
        $visited = [];

        while ($current && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;

            if (! $resolver->allows($user, $current, SharePermission::Viewer)) {
                break;
            }
            $trail[] = [
                'id' => $current->id,
                'uuid' => $current->uuid,
                'name' => $current->name,
                'icon' => $current->icon,
                'color' => $current->color,
            ];
            $current = $current->parent;
        }

        return array_reverse($trail);
    }

    private function serializeItem(DriveItem $item, $user, PermissionResolverService $resolver): array
    {
        $permission = $resolver->resolve($user, $item)?->value ?? 'viewer';
        $targetMissing = $item->isTargetMissing();

        return [
            'id' => $item->id,
            'uuid' => $item->uuid,
            'owner_id' => $item->owner_id,
            'owner_name' => $item->owner?->name,
            'parent_id' => $item->parent_id,
            'type' => $item->type->value,
            'name' => $item->name,
            'mime_type' => $item->mime_type,
            'extension' => $item->extension,
            'size_bytes' => $item->size_bytes,
            'icon' => $item->icon,
            'color' => $item->color,
            'is_pinned' => $item->is_pinned,
            'virus_status' => $item->virus_status?->value ?? 'pending',
            'is_quarantined' => $item->is_quarantined,
            'permission' => $permission,
            'has_public_link' => $item->shares->where('share_type', ShareType::PublicLink)->isNotEmpty(),
            'shares_count' => $item->shares->count(),
            'comments_count' => $item->comments_count ?? 0,
            'target' => $item->isSymlink() ? [
                'uuid' => $item->target?->uuid,
                'name' => $item->target?->name,
                'type' => $item->target?->type?->value,
                'mime_type' => $item->target?->mime_type,
                'extension' => $item->target?->extension,
                'is_missing' => $targetMissing,
            ] : null,
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}
