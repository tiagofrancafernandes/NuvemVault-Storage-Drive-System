<?php

namespace App\Jobs;

use App\Enums\VirusStatus;
use App\Models\DriveItem;
use App\Models\VirusScan;
use App\Services\ClamAvScannerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ScanDriveItemForViruses implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public function __construct(public VirusScan $virusScan)
    {
    }

    public function handle(ClamAvScannerService $scanner): void
    {
        $scan = $this->virusScan->fresh(['driveItem']);

        if (! $scan || ! $scan->driveItem) {
            return;
        }

        $scan->update([
            'status' => 'running',
            'started_at' => now(),
        ]);

        $root = $scan->driveItem;
        $files = $root->isFolder()
            ? $this->collectDescendantFiles($root)
            : ($root->isFile() ? [$root] : []);

        $filesScanned = 0;
        $threatsFound = 0;
        $signatures = [];
        $outputs = [];
        $hasError = false;

        foreach ($files as $file) {
            $result = $scanner->scanFile($file);
            $filesScanned++;
            $outputs[] = "[{$file->name}] {$result['output']}";

            if ($result['status'] === VirusStatus::Infected) {
                $threatsFound++;

                if ($result['signature']) {
                    $signatures[] = $result['signature'];
                }
            } elseif ($result['status'] === VirusStatus::Error) {
                $hasError = true;
            }
        }

        $finalStatus = $threatsFound > 0
            ? 'infected'
            : ($hasError ? 'failed' : 'clean');

        if ($root->isFolder()) {
            $root->update([
                'virus_status' => $threatsFound > 0 ? VirusStatus::Infected : ($hasError ? VirusStatus::Error : VirusStatus::Clean),
                'virus_scanned_at' => now(),
            ]);
        }

        $scan->update([
            'status' => $finalStatus,
            'files_scanned' => $filesScanned,
            'threats_found' => $threatsFound,
            'signature' => ! empty($signatures) ? implode(', ', array_unique($signatures)) : null,
            'raw_output' => implode("\n", $outputs) ?: 'No files to scan.',
            'finished_at' => now(),
        ]);
    }

    /**
     * @return list<DriveItem>
     */
    private function collectDescendantFiles(DriveItem $folder): array
    {
        $files = [];
        $children = DriveItem::withTrashed()
            ->where('parent_id', $folder->id)
            ->get();

        foreach ($children as $child) {
            if ($child->isFile()) {
                $files[] = $child;
            } elseif ($child->isFolder()) {
                $files = array_merge($files, $this->collectDescendantFiles($child));
            }
        }

        return $files;
    }
}
