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

class DriveFoldersAndMoveTest extends TestCase
{
    use RefreshDatabase;

    protected const MAX_PINNED_FOLDERS = 3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testCreatesFolderWithCustomIconAndColor(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('drive.folders.store'), [
                'name' => 'Legal Contracts',
                'icon' => 'mdi:gavel',
                'color' => '#006C4A',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('drive_items', [
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder->value,
            'name' => 'Legal Contracts',
            'icon' => 'mdi:gavel',
            'color' => '#006C4A',
        ]);
    }

    public function testEnforcesMaxThreePinnedFoldersAndAllowsPinningAfterUnpin(): void
    {
        $user = User::factory()->create();
        $folders = [];

        for ($i = 1; $i <= 4; $i++) {
            $folders[] = DriveItem::create([
                'owner_id' => $user->id,
                'type' => DriveItemType::Folder,
                'name' => "Folder {$i}",
            ]);
        }

        for ($i = 0; $i < static::MAX_PINNED_FOLDERS; $i++) {
            $this->actingAs($user)
                ->patch(route('drive.items.update', $folders[$i]->uuid), ['is_pinned' => true])
                ->assertSessionHas('success');
        }

        $this->actingAs($user)
            ->patch(route('drive.items.update', $folders[3]->uuid), ['is_pinned' => true])
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->patch(route('drive.items.update', $folders[0]->uuid), ['is_pinned' => false])
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->patch(route('drive.items.update', $folders[3]->uuid), ['is_pinned' => true])
            ->assertSessionHas('success');

        $this->assertSame(
            static::MAX_PINNED_FOLDERS,
            DriveItem::where('owner_id', $user->id)->where('is_pinned', true)->count()
        );
    }

    public function testCannotPinAFile(): void
    {
        $user = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'document.pdf',
        ]);

        $this->actingAs($user)
            ->patch(route('drive.items.update', $file->uuid), ['is_pinned' => true])
            ->assertStatus(422);
    }

    public function testViewerCannotCreateSubfolderRenameOrMove(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();

        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Read Only',
        ]);

        DriveShare::create([
            'drive_item_id' => $folder->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $viewer->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $this->actingAs($viewer)
            ->post(route('drive.folders.store'), [
                'name' => 'Unauthorized',
                'parent_uuid' => $folder->uuid,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('drive.items.update', $folder->uuid), ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('drive.items.move', $folder->uuid), ['destination_uuid' => null])
            ->assertForbidden();
    }

    public function testPreventsCircularMoveIntoSelfOrDeepDescendant(): void
    {
        $user = User::factory()->create();
        $root = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'Root',
        ]);
        $child = DriveItem::create([
            'owner_id' => $user->id,
            'parent_id' => $root->id,
            'type' => DriveItemType::Folder,
            'name' => 'Child',
        ]);
        $grandchild = DriveItem::create([
            'owner_id' => $user->id,
            'parent_id' => $child->id,
            'type' => DriveItemType::Folder,
            'name' => 'Grandchild',
        ]);

        $this->actingAs($user)
            ->post(route('drive.items.move', $root->uuid), ['destination_uuid' => $root->uuid])
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('drive.items.move', $root->uuid), ['destination_uuid' => $grandchild->uuid])
            ->assertSessionHas('error');

        $this->assertNull($root->fresh()->parent_id);
    }

    public function testFolderTreeExcludesTargetFolderAndDescendants(): void
    {
        $user = User::factory()->create();
        $moving = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'Moving',
        ]);
        $descendant = DriveItem::create([
            'owner_id' => $user->id,
            'parent_id' => $moving->id,
            'type' => DriveItemType::Folder,
            'name' => 'Descendant',
        ]);
        $other = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'Other',
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('drive.folders.tree', ['exclude' => $moving->uuid]))
            ->assertOk();

        $uuids = collect($response->json('folders'))->pluck('uuid')->all();

        $this->assertContains($other->uuid, $uuids);
        $this->assertNotContains($moving->uuid, $uuids);
        $this->assertNotContains($descendant->uuid, $uuids);
    }

    public function testMovesItemIntoValidDestinationFolder(): void
    {
        $user = User::factory()->create();
        $destination = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'Destination',
        ]);
        $file = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'notes.txt',
        ]);

        $this->actingAs($user)
            ->post(route('drive.items.move', $file->uuid), ['destination_uuid' => $destination->uuid])
            ->assertSessionHas('success');

        $this->assertSame($destination->id, $file->fresh()->parent_id);
    }
}
