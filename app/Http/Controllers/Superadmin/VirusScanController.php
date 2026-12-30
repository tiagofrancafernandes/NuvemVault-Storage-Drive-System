<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\DriveItemType;
use App\Http\Controllers\Controller;
use App\Jobs\ScanDriveItemForViruses;
use App\Models\DriveItem;
use App\Models\VirusScan;
use App\Services\ClamAvScannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VirusScanController extends Controller
{
    public function index(ClamAvScannerService $scanner): Response
    {
        $scans = VirusScan::with(['driveItem.owner:id,name,email', 'requestedBy:id,name'])
            ->latest()
            ->paginate(20);

        $scannableItems = DriveItem::with('owner:id,name,email')
            ->whereIn('type', [DriveItemType::Folder, DriveItemType::File])
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get(['id', 'uuid', 'owner_id', 'name', 'type', 'size_bytes', 'virus_status', 'is_quarantined']);

        return Inertia::render('Admin/VirusScans', [
            'scans' => $scans,
            'scannableItems' => $scannableItems,
            'clamavAvailable' => $scanner->isAvailable(),
            'clamavBinary' => config('nuvemvault.clamav.binary', '/bin/clamscan'),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_uuid' => ['required', 'string', 'exists:drive_items,uuid'],
            'sync' => ['boolean'],
        ]);

        $item = DriveItem::where('uuid', $validated['item_uuid'])->firstOrFail();

        $scan = VirusScan::create([
            'drive_item_id' => $item->id,
            'requested_by_id' => $request->user()->id,
            'scope' => $item->isFolder() ? 'folder' : 'file',
            'engine' => 'clamscan',
            'status' => 'queued',
        ]);

        if (! empty($validated['sync'])) {
            ScanDriveItemForViruses::dispatchSync($scan);
        } else {
            ScanDriveItemForViruses::dispatch($scan);
        }

        return back()->with('success', 'Varredura antivírus ClamAV iniciada.');
    }
}
