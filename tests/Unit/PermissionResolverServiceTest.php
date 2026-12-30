<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Enums\UserRole;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\Team;
use App\Models\User;
use App\Services\PermissionResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionResolverServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PermissionResolverService $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(PermissionResolverService::class);
    }

    public function testOwnerAlwaysReceivesOwnerPermission(): void
    {
        $owner = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'owned.pdf',
        ]);

        $permission = $this->resolver->resolve($owner, $item);

        $this->assertSame(SharePermission::Owner, $permission);
    }

    public function testResolvesDirectEmailShareCaseInsensitively(): void
    {
        $owner = User::factory()->create();
        $invitee = User::factory()->create(['email' => 'maria@example.com']);
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'shared.docx',
        ]);

        DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::User,
            'grantee_email' => 'MARIA@EXAMPLE.COM',
            'permission' => SharePermission::Commenter,
            'created_by_id' => $owner->id,
        ]);

        $this->assertSame(SharePermission::Commenter, $this->resolver->resolve($invitee, $item));
    }

    public function testInheritsHighestPermissionFromParentFolderAndTeam(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $parent = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Parent',
        ]);
        $child = DriveItem::create([
            'owner_id' => $owner->id,
            'parent_id' => $parent->id,
            'type' => DriveItemType::File,
            'name' => 'Child.xlsx',
        ]);

        $team = Team::create(['owner_id' => $owner->id, 'name' => 'Engineering']);
        $team->members()->attach($member->id, ['role' => 'member']);

        DriveShare::create([
            'drive_item_id' => $parent->id,
            'share_type' => ShareType::Team,
            'team_id' => $team->id,
            'permission' => SharePermission::Editor,
            'created_by_id' => $owner->id,
        ]);

        DriveShare::create([
            'drive_item_id' => $child->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $member->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $this->assertSame(SharePermission::Editor, $this->resolver->resolve($member, $child));
    }

    public function testIgnoresRevokedAndExpiredShares(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'secret.pdf',
        ]);

        DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $guest->id,
            'permission' => SharePermission::Editor,
            'created_by_id' => $owner->id,
            'revoked_at' => now(),
        ]);

        DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $guest->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertNull($this->resolver->resolve($guest, $item));
    }

    public function testAnonymousPublicLinkDowngradesEditAndCommentToViewer(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'collab.docx',
        ]);

        $share = DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::PublicLink,
            'permission' => SharePermission::Editor,
            'created_by_id' => $owner->id,
        ]);

        $this->assertSame(SharePermission::Viewer, $this->resolver->resolve(null, $item, $share->token));
        $this->assertSame(SharePermission::Editor, $this->resolver->resolve($user, $item, $share->token));
    }

    public function testQuarantinedItemIsBlockedForRegularUserAndAllowedForSuperadmin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'infected.exe',
            'is_quarantined' => true,
        ]);

        $this->assertFalse($this->resolver->allows($owner, $item, SharePermission::Viewer));
        $this->assertTrue($this->resolver->allows($admin, $item, SharePermission::Viewer));
    }
}
