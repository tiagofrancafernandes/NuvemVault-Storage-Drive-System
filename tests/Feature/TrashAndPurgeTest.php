<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Models\DriveItem;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrashAndPurgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Storage::fake('local');
    }

    public function testSoftDeleteUnpinsFolderAndRecordsTrashedBy(): void
    {
        $owner = User::factory()->create();
        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Pinned Folder',
            'is_pinned' => true,
            'pinned_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('drive.items.destroy', $folder->uuid))
            ->assertSessionHas('success');

        $trashed = DriveItem::onlyTrashed()->findOrFail($folder->id);

        $this->assertFalse($trashed->is_pinned);
        $this->assertNull($trashed->pinned_at);
        $this->assertSame($owner->id, $trashed->trashed_by_id);
    }

    public function testRestoreWorksForOwnerAndBlocksOtherUsers(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'recoverable.pdf',
        ]);
        $file->delete();

        $this->actingAs($stranger)
            ->post(route('drive.trash.restore', $file->uuid))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('drive.trash.restore', $file->uuid))
            ->assertSessionHas('success');

        $this->assertNull($file->fresh()->deleted_at);
    }

    public function testForceDeleteRemovesDatabaseRecordAndPhysicalFile(): void
    {
        $owner = User::factory()->create();
        $path = 'drive/force-delete.txt';
        Storage::disk('local')->put($path, 'delete me');

        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'force-delete.txt',
            'storage_disk' => 'local',
            'storage_path' => $path,
        ]);
        $file->delete();

        $this->actingAs($owner)
            ->delete(route('drive.trash.force', $file->uuid))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('drive_items', ['id' => $file->id]);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    public function testEmptyTrashOnlyDeletesCurrentUsersItems(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownerFile = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'mine.txt',
        ]);
        $ownerFile->delete();

        $otherFile = DriveItem::create([
            'owner_id' => $otherUser->id,
            'type' => DriveItemType::File,
            'name' => 'theirs.txt',
        ]);
        $otherFile->delete();

        $this->actingAs($owner)
            ->delete(route('drive.trash.empty'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('drive_items', ['id' => $ownerFile->id]);
        $this->assertDatabaseHas('drive_items', ['id' => $otherFile->id]);
    }

    public function testPurgeTrashCommandDeletesOnlyItemsOlderThanRetentionDays(): void
    {
        $user = User::factory()->create();
        $expiredPath = 'drive/expired.txt';
        Storage::disk('local')->put($expiredPath, 'old content');

        $expired = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'expired.txt',
            'storage_disk' => 'local',
            'storage_path' => $expiredPath,
        ]);
        $expired->delete();
        DriveItem::withTrashed()->where('id', $expired->id)->update(['deleted_at' => now()->subDays(31)]);

        $tenDaysOld = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'ten-days.txt',
        ]);
        $tenDaysOld->delete();
        DriveItem::withTrashed()->where('id', $tenDaysOld->id)->update(['deleted_at' => now()->subDays(10)]);

        $this->artisan('drive:purge-trash')->assertSuccessful();

        $this->assertDatabaseMissing('drive_items', ['id' => $expired->id]);
        $this->assertFalse(Storage::disk('local')->exists($expiredPath));
        $this->assertDatabaseHas('drive_items', ['id' => $tenDaysOld->id]);

        $this->artisan('drive:purge-trash --days=7')->assertSuccessful();
        $this->assertDatabaseMissing('drive_items', ['id' => $tenDaysOld->id]);
    }
}
