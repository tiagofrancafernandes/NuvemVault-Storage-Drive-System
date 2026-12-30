<?php

namespace App\Http\Controllers\Drive;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\VirusStatus;
use App\Http\Controllers\Controller;
use App\Models\DriveItem;
use App\Services\PermissionResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FolderController extends Controller
{
    public function store(Request $request, PermissionResolverService $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'parent_uuid' => ['nullable', 'string', 'exists:drive_items,uuid'],
            'icon' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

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
            'type' => DriveItemType::Folder,
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: 'mdi:folder',
            'color' => $validated['color'] ?: '#0037B0',
            'virus_status' => VirusStatus::Clean,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Pasta criada.' : 'Folder created.');
    }

    public function update(Request $request, DriveItem $item): RedirectResponse
    {
        $this->authorize('update', $item);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:80'],
            'color' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_pinned', $validated) && $validated['is_pinned'] && ! $item->is_pinned) {
            abort_unless($item->isFolder(), 422);

            $maxPinned = (int) config('nuvemvault.max_pinned_folders', 3);
            $currentPinnedCount = DriveItem::where('owner_id', $request->user()->id)
                ->where('type', DriveItemType::Folder)
                ->where('is_pinned', true)
                ->count();

            if ($currentPinnedCount >= $maxPinned) {
                return back()->with('error', app()->getLocale() === 'pt-BR'
                    ? "Você pode fixar no máximo {$maxPinned} pastas."
                    : "You can pin up to {$maxPinned} folders.");
            }

            $validated['pinned_at'] = now();
        } elseif (array_key_exists('is_pinned', $validated) && ! $validated['is_pinned']) {
            $validated['pinned_at'] = null;
        }

        $item->update($validated);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Item atualizado.' : 'Item updated.');
    }

    public function tree(Request $request): JsonResponse
    {
        $excludeParam = $request->query('exclude');
        $excludeUuids = is_array($excludeParam)
            ? array_filter($excludeParam, 'is_string')
            : (is_string($excludeParam) && $excludeParam !== '' ? [$excludeParam] : []);

        $folders = DriveItem::where('owner_id', $request->user()->id)
            ->where('type', DriveItemType::Folder)
            ->orderBy('name')
            ->get(['id', 'uuid', 'parent_id', 'name', 'icon', 'color']);

        $excludedIds = [];

        if (! empty($excludeUuids)) {
            $excludeItems = DriveItem::whereIn('uuid', $excludeUuids)->get();

            foreach ($excludeItems as $excludeItem) {
                $excludedIds = array_merge($excludedIds, $this->collectDescendantIds($excludeItem));
            }
            $excludedIds = array_values(array_unique($excludedIds));
        }

        return response()->json([
            'folders' => $folders
                ->reject(fn (DriveItem $f) => in_array($f->id, $excludedIds, true))
                ->values(),
        ]);
    }

    public function move(Request $request, DriveItem $item, PermissionResolverService $resolver): RedirectResponse
    {
        $this->authorize('update', $item);

        $validated = $request->validate([
            'destination_uuid' => ['nullable', 'string', 'exists:drive_items,uuid'],
        ]);

        $destination = null;

        if (! empty($validated['destination_uuid'])) {
            $destination = DriveItem::where('uuid', $validated['destination_uuid'])->firstOrFail();
            abort_unless($destination->isFolder(), 422);
            abort_unless($resolver->allows($request->user(), $destination, SharePermission::Editor), 403);

            // Prevent moving folder into itself or its descendants
            if ($item->isFolder() && $resolver->isSelfOrDescendant($destination, $item->id)) {
                return back()->with('error', app()->getLocale() === 'pt-BR'
                    ? 'Não é possível mover uma pasta para dentro dela mesma.'
                    : 'Cannot move a folder into itself or its subfolder.');
            }
        }

        $item->update([
            'parent_id' => $destination?->id,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Item movido com sucesso.' : 'Item moved successfully.');
    }

    public function moveBatch(Request $request, PermissionResolverService $resolver): RedirectResponse
    {
        $maxItems = (int) config('nuvemvault.max_batch_move_items', 100);

        $validated = $request->validate([
            'uuids' => ['required', 'array', 'min:1', "max:{$maxItems}"],
            'uuids.*' => ['required', 'string', 'distinct', 'exists:drive_items,uuid'],
            'destination_uuid' => ['nullable', 'string', 'exists:drive_items,uuid'],
        ]);

        $destination = null;

        if (! empty($validated['destination_uuid'])) {
            $destination = DriveItem::where('uuid', $validated['destination_uuid'])->firstOrFail();
            abort_unless($destination->isFolder(), 422);
            abort_unless($resolver->allows($request->user(), $destination, SharePermission::Editor), 403);
        }

        $items = DriveItem::whereIn('uuid', $validated['uuids'])->get();
        $movedCount = 0;

        DB::transaction(function () use ($items, $destination, $request, $resolver, &$movedCount): void {
            foreach ($items as $item) {
                $this->authorize('update', $item);

                if ($destination && $item->isFolder() && $resolver->isSelfOrDescendant($destination, $item->id)) {
                    continue;
                }

                $item->update([
                    'parent_id' => $destination?->id,
                ]);
                $movedCount++;
            }
        });

        if ($movedCount === 0) {
            return back()->with(
                'error',
                app()->getLocale() === 'pt-BR'
                    ? 'Nenhum item pôde ser movido para o destino selecionado.'
                    : 'No items could be moved to the selected destination.'
            );
        }

        return back()->with(
            'success',
            app()->getLocale() === 'pt-BR'
                ? "{$movedCount} item(ns) movido(s) com sucesso."
                : "{$movedCount} item(s) moved successfully."
        );
    }

    /**
     * @return list<int>
     */
    private function collectDescendantIds(DriveItem $folder): array
    {
        $ids = [$folder->id];
        $children = DriveItem::where('parent_id', $folder->id)
            ->where('type', DriveItemType::Folder)
            ->get(['id']);

        foreach ($children as $child) {
            $ids = array_merge($ids, $this->collectDescendantIds($child));
        }

        return $ids;
    }
}
