<?php

namespace App\Http\Controllers\Drive;

use App\Http\Controllers\Controller;
use App\Models\DriveItem;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrashController extends Controller
{
    public function index(Request $request): Response
    {
        $retentionDays = (int) config('nuvemvault.trash_retention_days', 30);

        $items = DriveItem::onlyTrashed()
            ->where('owner_id', $request->user()->id)
            ->orderByDesc('deleted_at')
            ->get()
            ->map(function (DriveItem $item) use ($retentionDays) {
                $purgeAt = $item->deleted_at?->copy()->addDays($retentionDays);

                return [
                    'id' => $item->id,
                    'uuid' => $item->uuid,
                    'name' => $item->name,
                    'type' => $item->type->value,
                    'extension' => $item->extension,
                    'size_bytes' => $item->size_bytes,
                    'icon' => $item->icon,
                    'color' => $item->color,
                    'deleted_at' => $item->deleted_at?->toIso8601String(),
                    'days_remaining' => $purgeAt ? max(0, (int) now()->diffInDays($purgeAt, false)) : $retentionDays,
                ];
            });

        return Inertia::render('Drive/Trash', [
            'items' => $items,
            'retentionDays' => $retentionDays,
        ]);
    }

    public function destroy(Request $request, DriveItem $item): RedirectResponse
    {
        $this->authorize('delete', $item);

        $item->update([
            'is_pinned' => false,
            'pinned_at' => null,
            'trashed_by_id' => $request->user()->id,
        ]);

        $item->delete();

        return back()->with('success', app()->getLocale() === 'pt-BR'
            ? 'Item movido para a lixeira (expira em 30 dias).'
            : 'Item moved to trash (expires in 30 days).');
    }

    public function restore(Request $request, string $uuid): RedirectResponse
    {
        $item = DriveItem::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('restore', $item);

        $item->restore();

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Item restaurado.' : 'Item restored.');
    }

    public function forceDelete(Request $request, string $uuid, FileStorageService $storage): RedirectResponse
    {
        if ($request->user()->isDemo()) {
            return back()->with(
                'error',
                app()->getLocale() === 'pt-BR'
                    ? 'Exclusão definitiva desabilitada para contas de demonstração.'
                    : 'Permanent deletion is disabled for demo accounts.'
            );
        }

        $item = DriveItem::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('forceDelete', $item);

        $storage->deletePhysicalFile($item);
        $item->forceDelete();

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Item excluído permanentemente.' : 'Item permanently deleted.');
    }

    public function empty(Request $request, FileStorageService $storage): RedirectResponse
    {
        if ($request->user()->isDemo()) {
            return back()->with(
                'error',
                app()->getLocale() === 'pt-BR'
                    ? 'Esvaziar lixeira está desabilitado para contas de demonstração.'
                    : 'Emptying trash is disabled for demo accounts.'
            );
        }

        $items = DriveItem::onlyTrashed()
            ->where('owner_id', $request->user()->id)
            ->get();

        foreach ($items as $item) {
            $storage->deletePhysicalFile($item);
            $item->forceDelete();
        }

        return back()->with('success', app()->getLocale() === 'pt-BR' ? 'Lixeira esvaziada.' : 'Trash emptied.');
    }
}
