<?php

namespace App\Services;

use App\Enums\DriveItemType;
use App\Enums\VirusStatus;
use App\Models\DriveItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public function storeUpload(UploadedFile $file, User $folderOwner, ?DriveItem $parent = null): DriveItem
    {
        $disk = config('nuvemvault.storage_disk', 'local');
        $uuid = (string) Str::uuid();
        $extension = strtolower($file->getClientOriginalExtension() ?: '');
        $safeName = $file->getClientOriginalName();
        $directory = "drive/{$folderOwner->id}/" . now()->format('Y/m');
        $filename = $extension ? "{$uuid}.{$extension}" : $uuid;

        $path = $file->storeAs($directory, $filename, $disk);
        $fullPath = Storage::disk($disk)->path($path);
        $sha256 = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;

        return DriveItem::create([
            'uuid' => $uuid,
            'owner_id' => $folderOwner->id,
            'parent_id' => $parent?->id,
            'type' => DriveItemType::File,
            'name' => $safeName,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'extension' => $extension ?: null,
            'size_bytes' => (int) $file->getSize(),
            'storage_disk' => $disk,
            'storage_path' => $path,
            'sha256_hash' => $sha256,
            'virus_status' => VirusStatus::Pending,
        ]);
    }

    public function deletePhysicalFile(DriveItem $item): void
    {
        if (! $item->isFile() || ! $item->storage_path) {
            return;
        }

        $disk = $item->storage_disk ?: config('nuvemvault.storage_disk', 'local');

        if (Storage::disk($disk)->exists($item->storage_path)) {
            Storage::disk($disk)->delete($item->storage_path);
        }
    }

    public function stream(DriveItem $item, Request $request, bool $download = false): StreamedResponse
    {
        $disk = Storage::disk($item->storage_disk ?: config('nuvemvault.storage_disk', 'local'));
        abort_unless($item->storage_path && $disk->exists($item->storage_path), 404);

        $filePath = $disk->path($item->storage_path);
        $fileSize = filesize($filePath);
        $mimeType = $item->mime_type ?: 'application/octet-stream';
        $etag = '"' . ($item->sha256_hash ?: md5($item->uuid . $fileSize)) . '"';

        $disposition = $download ? 'attachment' : 'inline';
        $safeFilename = str_replace(['"', '\\'], '', $item->name);

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'Accept-Ranges' => 'bytes',
            'ETag' => $etag,
            'Cache-Control' => 'private, max-age=3600, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // 304 Not Modified check
        $ifNoneMatch = $request->header('If-None-Match');

        if ($ifNoneMatch && trim($ifNoneMatch) === $etag) {
            return response()->stream(function () {
            }, 304, $headers);
        }

        // HTTP 206 Range request support (video/audio seeking)
        $range = $request->header('Range');
        $start = 0;
        $end = $fileSize - 1;
        $status = 200;

        if ($range && preg_match('/bytes=(\d*)-(\d*)/', $range, $matches)) {
            if ($matches[1] !== '') {
                $start = (int) $matches[1];
            }

            if ($matches[2] !== '') {
                $end = (int) $matches[2];
            }
            $end = min($end, $fileSize - 1);

            if ($start > $end || $start >= $fileSize) {
                return response()->stream(function () {
                }, 416, [
                    'Content-Range' => "bytes */{$fileSize}",
                ]);
            }

            $status = 206;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        return response()->stream(function () use ($filePath, $start, $length) {
            $handle = fopen($filePath, 'rb');

            if ($handle === false) {
                return;
            }
            fseek($handle, $start);
            $remaining = $length;
            $chunkSize = 1024 * 64;

            while ($remaining > 0 && ! feof($handle)) {
                $read = min($chunkSize, $remaining);
                echo fread($handle, $read);
                flush();
                $remaining -= $read;
            }
            fclose($handle);
        }, $status, $headers);
    }
}
