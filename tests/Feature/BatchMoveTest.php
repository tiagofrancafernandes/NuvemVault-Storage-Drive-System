<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchMoveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testBatchMoveMovesMultipleItemsToDestinationAndRoot(): void
    {
        $owner = User::factory()->create();
        $destination = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Target Folder',
        ]);

        $fileA = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'a.txt',
        ]);
        $fileB = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'b.txt',
        ]);

        $this->actingAs($owner)
            ->post(route('drive.items.move-batch'), [
                'uuids' => [$fileA->uuid, $fileB->uuid],
                'destination_uuid' => $destination->uuid,
            ])
            ->assertSessionHas('success');

        $this->assertSame($destination->id, $fileA->fresh()->parent_id);
        $this->assertSame($destination->id, $fileB->fresh()->parent_id);

        // Move back to root
        $this->actingAs($owner)
            ->post(route('drive.items.move-batch'), [
                'uuids' => [$fileA->uuid, $fileB->uuid],
                'destination_uuid' => null,
            ])
            ->assertSessionHas('success');

        $this->assertNull($fileA->fresh()->parent_id);
        $this->assertNull($fileB->fresh()->parent_id);
    }

    public function testBatchMoveSkipsCircularFolderAndReportsErrorWhenNoneMoved(): void
    {
        $owner = User::factory()->create();
        $parent = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Parent',
        ]);
        $child = DriveItem::create([
            'owner_id' => $owner->id,
            'parent_id' => $parent->id,
            'type' => DriveItemType::Folder,
            'name' => 'Child',
        ]);

        $this->actingAs($owner)
            ->post(route('drive.items.move-batch'), [
                'uuids' => [$parent->uuid],
                'destination_uuid' => $child->uuid,
            ])
            ->assertSessionHas('error');

        $this->assertNull($parent->fresh()->parent_id);
    }

    public function testBatchMoveRejectsMoreThanMaxAllowedItems(): void
    {
        $owner = User::factory()->create();
        $max = (int) config('nuvemvault.max_batch_move_items', 100);
        $uuids = [];

        for ($i = 0; $i < $max + 1; $i++) {
            $uuids[] = DriveItem::create([
                'owner_id' => $owner->id,
                'type' => DriveItemType::File,
                'name' => "file-{$i}.txt",
            ])->uuid;
        }

        $this->actingAs($owner)
            ->post(route('drive.items.move-batch'), [
                'uuids' => $uuids,
                'destination_uuid' => null,
            ])
            ->assertSessionHasErrors('uuids');
    }

    public function testBatchMoveRequiresEditorPermissionOnDestination(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $readonlyFolder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Read Only',
        ]);
        DriveShare::create([
            'drive_item_id' => $readonlyFolder->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $viewer->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $viewerFile = DriveItem::create([
            'owner_id' => $viewer->id,
            'type' => DriveItemType::File,
            'name' => 'mine.txt',
        ]);

        $this->actingAs($viewer)
            ->post(route('drive.items.move-batch'), [
                'uuids' => [$viewerFile->uuid],
                'destination_uuid' => $readonlyFolder->uuid,
            ])
            ->assertForbidden();
    }

    public function testFoldersTreeExcludesMultipleFoldersWhenArrayPassed(): void
    {
        $owner = User::factory()->create();
        $folderA = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Folder A',
        ]);
        $folderB = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Folder B',
        ]);
        $folderC = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Folder C',
        ]);

        $response = $this->actingAs($owner)
            ->getJson(route('drive.folders.tree', ['exclude' => [$folderA->uuid, $folderB->uuid]]))
            ->assertOk();

        $uuids = collect($response->json('folders'))->pluck('uuid')->all();

        $this->assertContains($folderC->uuid, $uuids);
        $this->assertNotContains($folderA->uuid, $uuids);
        $this->assertNotContains($folderB->uuid, $uuids);
    }
}
