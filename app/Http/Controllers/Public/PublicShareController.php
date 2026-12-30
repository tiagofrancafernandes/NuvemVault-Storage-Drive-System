<?php

namespace App\Http\Controllers\Public;

use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Http\Controllers\Controller;
use App\Models\DriveComment;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Services\FileStorageService;
use App\Services\PermissionResolverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicShareController extends Controller
{
    public function show(Request $request, string $token, PermissionResolverService $resolver): Response
    {
        $share = $this->findActiveShare($token);
        $rootItem = $share->driveItem;

        abort_if(! $rootItem || $rootItem->trashed() || $rootItem->is_quarantined, 404);

        $effectivePermission = $resolver->resolve($request->user(), $rootItem, $token);
        abort_unless($effectivePermission, 403);

        $children = [];

        if ($rootItem->isFolder()) {
            $children = DriveItem::where('parent_id', $rootItem->id)
                ->where('is_quarantined', false)
                ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get()
                ->map(fn (DriveItem $item) => [
                    'id' => $item->id,
                    'uuid' => $item->uuid,
                    'name' => $item->name,
                    'type' => $item->type->value,
                    'mime_type' => $item->mime_type,
                    'extension' => $item->extension,
                    'size_bytes' => $item->size_bytes,
                    'icon' => $item->icon,
                    'color' => $item->color,
                    'updated_at' => $item->updated_at?->toIso8601String(),
                ]);
        }

        $comments = $rootItem->comments()->with('user:id,name,email')->get()->map(fn (DriveComment $c) => [
            'id' => $c->id,
            'body' => $c->body,
            'author_name' => $c->user?->name ?? $c->guest_name ?? 'Convidado',
            'created_at' => $c->created_at?->toIso8601String(),
        ]);

        return Inertia::render('Public/PublicShare', [
            'token' => $token,
            'share' => [
                'permission' => $share->permission->value,
                'effective_permission' => $effectivePermission->value,
                'expires_at' => $share->expires_at?->toIso8601String(),
                'requires_login_to_comment' => $share->permission->rank() >= SharePermission::Commenter->rank() && ! $request->user(),
            ],
            'item' => [
                'id' => $rootItem->id,
                'uuid' => $rootItem->uuid,
                'name' => $rootItem->name,
                'type' => $rootItem->type->value,
                'mime_type' => $rootItem->mime_type,
                'extension' => $rootItem->extension,
                'size_bytes' => $rootItem->size_bytes,
                'icon' => $rootItem->icon,
                'color' => $rootItem->color,
                'updated_at' => $rootItem->updated_at?->toIso8601String(),
                'owner_name' => $rootItem->owner?->name,
            ],
            'children' => $children,
            'comments' => $comments,
        ]);
    }

    public function stream(
        Request $request,
        string $token,
        ?DriveItem $item,
        PermissionResolverService $resolver,
        FileStorageService $storage
    ): StreamedResponse {
        $share = $this->findActiveShare($token);
        $target = ($item && $item->exists) ? $item : $share->driveItem;

        abort_if(! $target || $target->trashed() || $target->is_quarantined, 404);
        abort_unless($resolver->allows($request->user(), $target, SharePermission::Viewer, $token), 403);

        if ($target->isSymlink() && $target->target && ! $target->target->trashed()) {
            $target = $target->target;
        }

        abort_unless($target->isFile(), 404);

        return $storage->stream($target, $request, download: false);
    }

    public function download(
        Request $request,
        string $token,
        ?DriveItem $item,
        PermissionResolverService $resolver,
        FileStorageService $storage
    ): StreamedResponse {
        $share = $this->findActiveShare($token);
        $target = ($item && $item->exists) ? $item : $share->driveItem;

        abort_if(! $target || $target->trashed() || $target->is_quarantined, 404);
        abort_unless($resolver->allows($request->user(), $target, SharePermission::Viewer, $token), 403);

        if ($target->isSymlink() && $target->target && ! $target->target->trashed()) {
            $target = $target->target;
        }

        abort_unless($target->isFile(), 404);

        return $storage->stream($target, $request, download: true);
    }

    public function storeComment(Request $request, string $token): RedirectResponse
    {
        $share = $this->findActiveShare($token);
        abort_unless($share->permission->allows(SharePermission::Commenter), 403);

        $rules = [
            'body' => ['required', 'string', 'max:2000'],
        ];

        if (! $request->user()) {
            $rules['guest_name'] = ['required', 'string', 'max:120'];
            $rules['guest_email'] = ['nullable', 'email', 'max:180'];
        }

        $validated = $request->validate($rules);

        $sanitizedBody = trim(strip_tags($validated['body']));
        abort_if($sanitizedBody === '', 422, 'Comment body cannot be empty.');

        DriveComment::create([
            'drive_item_id' => $share->drive_item_id,
            'user_id' => $request->user()?->id,
            'guest_name' => $validated['guest_name'] ?? null,
            'guest_email' => $validated['guest_email'] ?? null,
            'body' => $sanitizedBody,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Comentário adicionado.' : 'Comment added.');
    }

    private function findActiveShare(string $token): DriveShare
    {
        $share = DriveShare::with(['driveItem.owner'])
            ->where('share_type', ShareType::PublicLink)
            ->where('token', $token)
            ->first();

        abort_if(! $share || ! $share->isActive(), 404);

        return $share;
    }
}
