<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use App\Services\QuotaService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriveFilesAndSymlinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Storage::fake('local');
    }

    public function testUploadStoresFileComputesSha256AndDebitsQuota(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('proposal.pdf', 64, 'application/pdf');

        $this->actingAs($user)
            ->post(route('drive.items.upload'), ['files' => [$file]])
            ->assertSessionHas('success');

        $stored = DriveItem::where('owner_id', $user->id)->where('name', 'proposal.pdf')->firstOrFail();

        $this->assertNotNull($stored->sha256_hash);
        $this->assertTrue(Storage::disk('local')->exists($stored->storage_path));
        $this->assertSame($stored->size_bytes, app(QuotaService::class)->getUsedBytes($user));
    }

    public function testUploadIsRejectedWhenFolderOwnerQuotaIsExceeded(): void
    {
        $owner = User::factory()->create();
        $freeBytes = (int) Plan::where('slug', 'free')->value('storage_bytes');

        // Fill owner's quota completely
        DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'existing-huge.bin',
            'size_bytes' => $freeBytes,
        ]);

        $file = UploadedFile::fake()->create('overflow.pdf', 10, 'application/pdf');

        $this->actingAs($owner)
            ->post(route('drive.items.upload'), ['files' => [$file]])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('drive_items', [
            'owner_id' => $owner->id,
            'name' => 'overflow.pdf',
        ]);
    }

    public function testTeamEditorUploadDebitsFolderOwnerQuotaNotUploader(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();

        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Shared Workspace',
        ]);

        $team = Team::create(['owner_id' => $owner->id, 'name' => 'Core Team']);
        $team->members()->attach($editor->id, ['role' => 'member']);

        DriveShare::create([
            'drive_item_id' => $folder->id,
            'share_type' => ShareType::Team,
            'team_id' => $team->id,
            'permission' => SharePermission::Editor,
            'created_by_id' => $owner->id,
        ]);

        $file = UploadedFile::fake()->create('shared-doc.pdf', 100, 'application/pdf');

        $this->actingAs($editor)
            ->post(route('drive.items.upload'), [
                'parent_uuid' => $folder->uuid,
                'files' => [$file],
            ])
            ->assertSessionHas('success');

        $quota = app(QuotaService::class);

        $this->assertGreaterThan(0, $quota->getUsedBytes($owner));
        $this->assertSame(0, $quota->getUsedBytes($editor));
    }

    public function testViewerAndCommenterCannotUploadToSharedFolder(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();

        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Comment Only',
        ]);

        DriveShare::create([
            'drive_item_id' => $folder->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $commenter->id,
            'permission' => SharePermission::Commenter,
            'created_by_id' => $owner->id,
        ]);

        $file = UploadedFile::fake()->create('blocked.pdf', 10, 'application/pdf');

        $this->actingAs($commenter)
            ->post(route('drive.items.upload'), [
                'parent_uuid' => $folder->uuid,
                'files' => [$file],
            ])
            ->assertForbidden();
    }

    public function testSymlinkCreationQuotaAndMissingTargetDetection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $target = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'original.pdf',
            'size_bytes' => 500000,
        ]);

        // User without access cannot create symlink
        $this->actingAs($other)
            ->post(route('drive.items.symlink'), ['target_uuid' => $target->uuid])
            ->assertForbidden();

        // Owner creates symlink
        $this->actingAs($owner)
            ->post(route('drive.items.symlink'), [
                'target_uuid' => $target->uuid,
                'name' => 'Shortcut to Original',
            ])
            ->assertSessionHas('success');

        $symlink = DriveItem::where('type', DriveItemType::Symlink)
            ->where('target_item_id', $target->id)
            ->firstOrFail();

        $this->assertSame(500000, app(QuotaService::class)->getUsedBytes($owner));
        $this->assertFalse($symlink->isTargetMissing());

        $target->delete();

        $this->assertTrue($symlink->fresh()->isTargetMissing());

        $this->actingAs($owner)
            ->get(route('drive.items.stream', $symlink->uuid))
            ->assertNotFound();
    }

    public function testCommentsEnforceCommenterPermission(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $commenter = User::factory()->create();

        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'review.docx',
        ]);

        DriveShare::create([
            'drive_item_id' => $file->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $viewer->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        DriveShare::create([
            'drive_item_id' => $file->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $commenter->id,
            'permission' => SharePermission::Commenter,
            'created_by_id' => $owner->id,
        ]);

        $this->actingAs($viewer)
            ->postJson(route('drive.items.comments.store', $file->uuid), ['body' => 'Should fail'])
            ->assertForbidden();

        $this->actingAs($commenter)
            ->postJson(route('drive.items.comments.store', $file->uuid), ['body' => 'Looks good!'])
            ->assertCreated()
            ->assertJsonPath('comment.body', 'Looks good!');

        $this->actingAs($viewer)
            ->getJson(route('drive.items.comments.index', $file->uuid))
            ->assertOk()
            ->assertJsonCount(1, 'comments');
    }
}
