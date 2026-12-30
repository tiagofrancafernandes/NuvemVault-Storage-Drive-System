<?php

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Enums\UserRole;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\Team;
use App\Models\User;
use App\Services\LifetimePricingService;
use App\Services\LocaleResolverService;
use App\Services\QuotaService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NuvemVaultCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function testLocaleResolverNormalizesPtVariantsToPtBr(): void
    {
        $resolver = app(LocaleResolverService::class);

        $this->assertSame('pt-BR', $resolver->normalize('pt'));
        $this->assertSame('pt-BR', $resolver->normalize('pt-br'));
        $this->assertSame('pt-BR', $resolver->normalize('pt-brr'));
        $this->assertSame('pt-BR', $resolver->normalize('pt_BR'));
        $this->assertSame('pt-BR', $resolver->normalize('pt--BR'));
        $this->assertSame('en-US', $resolver->normalize('en-GB'));
        $this->assertSame('en-US', $resolver->normalize('en'));
    }

    public function testLifetimeStorageProgressiveDiscounts(): void
    {
        $pricing = app(LifetimePricingService::class);

        $this->assertSame(0, $pricing->calculateFromMb(1024)['discount_percent']); // 1 GB
        $this->assertSame(10, $pricing->calculateFromMb(5 * 1024)['discount_percent']); // 5 GB
        $this->assertSame(20, $pricing->calculateFromMb(15 * 1024)['discount_percent']); // 15 GB
        $this->assertSame(25, $pricing->calculateFromMb(30 * 1024)['discount_percent']); // 30 GB
        $this->assertSame(35, $pricing->calculateFromMb(50 * 1024)['discount_percent']); // 50 GB
    }

    public function testRegularUserCannotAccessSuperadminRoutes(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function testSuspendedUserIsLoggedOutFromDrive(): void
    {
        $user = User::factory()->create([
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);

        $this->actingAs($user)->get('/drive')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function testMaxThreePinnedFoldersEnforced(): void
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

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)
                ->patch(route('drive.items.update', $folders[$i]->uuid), ['is_pinned' => true])
                ->assertSessionHas('success');
        }

        $this->actingAs($user)
            ->patch(route('drive.items.update', $folders[3]->uuid), ['is_pinned' => true])
            ->assertSessionHas('error');

        $this->assertSame(3, DriveItem::where('owner_id', $user->id)->where('is_pinned', true)->count());
    }

    public function testCannotMoveFolderIntoItsOwnDescendant(): void
    {
        $user = User::factory()->create();
        $parent = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'Parent',
        ]);
        $child = DriveItem::create([
            'owner_id' => $user->id,
            'parent_id' => $parent->id,
            'type' => DriveItemType::Folder,
            'name' => 'Child',
        ]);

        $this->actingAs($user)
            ->post(route('drive.items.move', $parent->uuid), ['destination_uuid' => $child->uuid])
            ->assertSessionHas('error');

        $this->assertNull($parent->fresh()->parent_id);
    }

    public function testTeamEditorUploadDebitsFolderOwnerQuota(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $editor = User::factory()->create();

        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Shared Project',
        ]);

        $team = Team::create([
            'owner_id' => $owner->id,
            'name' => 'Core Team',
        ]);
        $team->members()->attach($editor->id, ['role' => 'member']);

        DriveShare::create([
            'drive_item_id' => $folder->id,
            'share_type' => ShareType::Team,
            'team_id' => $team->id,
            'permission' => SharePermission::Editor,
            'created_by_id' => $owner->id,
        ]);

        $file = UploadedFile::fake()->create('doc.pdf', 120, 'application/pdf');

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

    public function testSymlinkDoesNotDuplicateQuotaAndDetectsMissingTarget(): void
    {
        $user = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'report.pdf',
            'size_bytes' => 500000,
        ]);

        $symlink = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Symlink,
            'target_item_id' => $file->id,
            'name' => 'Shortcut',
            'size_bytes' => 0,
        ]);

        $this->assertSame(500000, app(QuotaService::class)->getUsedBytes($user));
        $this->assertFalse($symlink->isTargetMissing());

        $file->delete();
        $this->assertTrue($symlink->fresh()->isTargetMissing());
    }

    public function testTrashPurgeCommandDeletesOnlyItemsOlderThan30Days(): void
    {
        $user = User::factory()->create();

        $old = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'old.txt',
        ]);
        $old->delete();
        DriveItem::withTrashed()->where('id', $old->id)->update(['deleted_at' => now()->subDays(31)]);

        $recent = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'recent.txt',
        ]);
        $recent->delete();

        $this->artisan('drive:purge-trash')->assertSuccessful();

        $this->assertDatabaseMissing('drive_items', ['id' => $old->id]);
        $this->assertDatabaseHas('drive_items', ['id' => $recent->id]);
    }

    public function testStreamingEndpointSupportsEtagAndRangeRequests(): void
    {
        Storage::fake('local');
        $content = str_repeat('0123456789', 50);
        Storage::disk('local')->put('drive/test.txt', $content);

        $user = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'test.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => strlen($content),
            'storage_disk' => 'local',
            'storage_path' => 'drive/test.txt',
            'sha256_hash' => hash('sha256', $content),
        ]);

        $response = $this->actingAs($user)
            ->withHeaders(['Range' => 'bytes=0-9'])
            ->get(route('drive.items.stream', $item->uuid));

        $response->assertStatus(206);
        $response->assertHeader('Accept-Ranges', 'bytes');
        $response->assertHeader('Content-Range', 'bytes 0-9/' . strlen($content));
        $response->assertHeader('ETag', '"' . hash('sha256', $content) . '"');
    }

    public function testPublicShareLinkAndRevocation(): void
    {
        $owner = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'public.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $share = DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::PublicLink,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $this->get(route('share.show', $share->token))->assertOk();

        $share->update(['revoked_at' => now()]);

        $this->get(route('share.show', $share->token))->assertNotFound();
    }
}
