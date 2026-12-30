<?php

namespace App\Services;

use App\Enums\VirusStatus;
use App\Models\DriveItem;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ClamAvScannerService
{
    public function isAvailable(): bool
    {
        $binary = (string) config('nuvemvault.clamav.binary', '/bin/clamscan');

        return config('nuvemvault.clamav.enabled', true) && is_executable($binary);
    }

    /**
     * Scan a single file item using ClamAV (array arguments, no shell interpolation).
     *
     * @return array{status: VirusStatus, signature: ?string, output: string}
     */
    public function scanFile(DriveItem $item): array
    {
        if (! $item->isFile() || ! $item->storage_path) {
            return [
                'status' => VirusStatus::Clean,
                'signature' => null,
                'output' => 'Non-file item skipped.',
            ];
        }

        $disk = Storage::disk($item->storage_disk ?: config('nuvemvault.storage_disk', 'local'));

        if (! $disk->exists($item->storage_path)) {
            return [
                'status' => VirusStatus::Error,
                'signature' => null,
                'output' => 'Physical file not found on disk.',
            ];
        }

        if (! $this->isAvailable()) {
            return [
                'status' => VirusStatus::Error,
                'signature' => null,
                'output' => 'ClamAV binary is not enabled or executable.',
            ];
        }

        $binary = (string) config('nuvemvault.clamav.binary', '/bin/clamscan');
        $timeout = (int) config('nuvemvault.clamav.timeout_seconds', 60);
        $fullPath = $disk->path($item->storage_path);

        $process = new Process([$binary, '--no-summary', $fullPath]);
        $process->setTimeout($timeout);
        $process->run();

        $output = trim($process->getOutput() . ' ' . $process->getErrorOutput());
        $exitCode = $process->getExitCode();

        // ClamAV exit codes: 0 = clean, 1 = virus found, 2 = error
        if ($exitCode === 0) {
            $item->update([
                'virus_status' => VirusStatus::Clean,
                'virus_scanned_at' => now(),
                'is_quarantined' => false,
            ]);

            return [
                'status' => VirusStatus::Clean,
                'signature' => null,
                'output' => $output ?: 'OK',
            ];
        }

        if ($exitCode === 1) {
            $signature = null;

            if (preg_match('/:\s*([^\s]+)\s+FOUND/i', $output, $matches)) {
                $signature = $matches[1];
            }

            $item->update([
                'virus_status' => VirusStatus::Infected,
                'virus_scanned_at' => now(),
                'is_quarantined' => true,
            ]);

            return [
                'status' => VirusStatus::Infected,
                'signature' => $signature ?? 'UNKNOWN',
                'output' => $output,
            ];
        }

        $item->update([
            'virus_status' => VirusStatus::Error,
            'virus_scanned_at' => now(),
        ]);

        return [
            'status' => VirusStatus::Error,
            'signature' => null,
            'output' => $output ?: "clamscan exited with code {$exitCode}",
        ];
    }
}
