<?php

namespace App\Http\Controllers\Drive;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\VirusStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ScanDriveItemForViruses;
use App\Models\DriveComment;
use App\Models\DriveItem;
use App\Models\VirusScan;
use App\Services\FileStorageService;
use App\Services\PermissionResolverService;
use App\Services\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function upload(
        Request $request,
        PermissionResolverService $resolver,
        QuotaService $quota,
        FileStorageService $storage
    ): RedirectResponse {
        $user = $request->user();
        $maxMb = $user->isDemo()
            ? (int) config('nuvemvault.demo.max_upload_size_mb', 5)
            : (int) config('nuvemvault.max_upload_size_mb', 512);
        $maxKb = $maxMb * 1024;

        $fileRules = ['required', 'file', "max:{$maxKb}"];

        if ($user->isDemo()) {
            $allowed = (array) config('nuvemvault.demo.allowed_extensions', []);
            $fileRules[] = 'extensions:' . implode(',', $allowed);
        }

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => $fileRules,
            'parent_uuid' => ['nullable', 'string', 'exists:drive_items,uuid'],
        ]);

        $parent = null;
        $quotaOwner = $request->user();

        if (! empty($validated['parent_uuid'])) {
            $parent = DriveItem::where('uuid', $validated['parent_uuid'])->firstOrFail();
            abort_unless($parent->isFolder(), 422);
            abort_unless($resolver->allows($request->user(), $parent, SharePermission::Editor), 403);
            $quotaOwner = $parent->owner;
        }

        $totalIncoming = 0;

        foreach ($request->file('files', []) as $file) {
            $totalIncoming += (int) $file->getSize();
        }

        if (! $quota->canStore($quotaOwner, $totalIncoming)) {
            return back()->with('error', app()->getLocale() === 'pt-BR'
                ? 'Espaço insuficiente na conta do proprietário desta pasta.'
                : 'Insufficient storage quota on the folder owner account.');
        }

        $scanOnUpload = (bool) config('nuvemvault.clamav.scan_on_upload', false);

        foreach ($request->file('files', []) as $file) {
            $item = $storage->storeUpload($file, $quotaOwner, $parent);

            if ($scanOnUpload) {
                $scan = VirusScan::create([
                    'drive_item_id' => $item->id,
                    'requested_by_id' => $request->user()->id,
                    'scope' => 'file',
                    'engine' => 'clamscan',
                    'status' => 'queued',
                ]);
                ScanDriveItemForViruses::dispatch($scan);
            }
        }

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Arquivo(s) enviado(s) com sucesso.' : 'File(s) uploaded successfully.');
    }

    public function storeSymlink(Request $request, PermissionResolverService $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'target_uuid' => ['required', 'string', 'exists:drive_items,uuid'],
            'parent_uuid' => ['nullable', 'string', 'exists:drive_items,uuid'],
            'name' => ['nullable', 'string', 'max:180'],
        ]);

        $target = DriveItem::where('uuid', $validated['target_uuid'])->firstOrFail();
        abort_unless($resolver->allows($request->user(), $target, SharePermission::Viewer), 403);

        $parent = null;
        $ownerId = $request->user()->id;

        if (! empty($validated['parent_uuid'])) {
            $parent = DriveItem::where('uuid', $validated['parent_uuid'])->firstOrFail();
            abort_unless($parent->isFolder(), 422);
            abort_unless($resolver->allows($request->user(), $parent, SharePermission::Editor), 403);
            $ownerId = $parent->owner_id;
        }

        DriveItem::create([
            'owner_id' => $ownerId,
            'parent_id' => $parent?->id,
            'type' => DriveItemType::Symlink,
            'target_item_id' => $target->id,
            'name' => $validated['name'] ?: "Atalho — {$target->name}",
            'icon' => 'mdi:link-variant',
            'color' => $target->color ?: '#006C4A',
            'virus_status' => VirusStatus::Clean,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Link simbólico criado.' : 'Symbolic link created.');
    }

    public function stream(Request $request, DriveItem $item, FileStorageService $storage): StreamedResponse
    {
        $this->authorize('view', $item);

        $target = $item;

        if ($item->isSymlink()) {
            abort_if($item->isTargetMissing(), 404);
            $target = $item->target;
            $this->authorize('view', $target);
        }

        abort_unless($target->isFile(), 404);

        return $storage->stream($target, $request, download: false);
    }

    public function download(Request $request, DriveItem $item, FileStorageService $storage): StreamedResponse
    {
        $this->authorize('view', $item);

        $target = $item;

        if ($item->isSymlink()) {
            abort_if($item->isTargetMissing(), 404);
            $target = $item->target;
            $this->authorize('view', $target);
        }

        abort_unless($target->isFile(), 404);

        return $storage->stream($target, $request, download: true);
    }

    public function comments(DriveItem $item): JsonResponse
    {
        $this->authorize('view', $item);

        $comments = $item->comments()->with('user:id,name,email')->get()->map(fn (DriveComment $c) => [
            'id' => $c->id,
            'body' => $c->body,
            'author_name' => $c->user?->name ?? $c->guest_name ?? 'Convidado',
            'user_id' => $c->user_id,
            'created_at' => $c->created_at?->toIso8601String(),
        ]);

        return response()->json(['comments' => $comments]);
    }

    public function storeComment(Request $request, DriveItem $item): JsonResponse
    {
        $this->authorize('comment', $item);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $comment = DriveComment::create([
            'drive_item_id' => $item->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'author_name' => $request->user()->name,
                'user_id' => $request->user()->id,
                'created_at' => $comment->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function linkableItems(Request $request): JsonResponse
    {
        $items = DriveItem::where('owner_id', $request->user()->id)
            ->whereIn('type', [DriveItemType::Folder, DriveItemType::File])
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->limit(100)
            ->get(['uuid', 'name', 'type', 'extension', 'icon', 'color']);

        return response()->json(['items' => $items]);
    }
}
