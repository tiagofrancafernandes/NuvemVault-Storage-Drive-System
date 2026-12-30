<?php

namespace App\Console\Commands;

use App\Models\DriveItem;
use App\Services\FileStorageService;
use Illuminate\Console\Command;

class PurgeExpiredTrashCommand extends Command
{
    protected $signature = 'drive:purge-trash {--days= : Override retention days}';

    protected $description = 'Permanently delete trashed drive items older than the retention period (default 30 days)';

    public function handle(FileStorageService $storage): int
    {
        $days = (int) ($this->option('days') ?: config('nuvemvault.trash_retention_days', 30));
        $cutoff = now()->subDays($days);

        $expired = DriveItem::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->get();

        $count = 0;

        foreach ($expired as $item) {
            $storage->deletePhysicalFile($item);
            $item->forceDelete();
            $count++;
        }

        $this->info("Purged {$count} expired drive item(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
