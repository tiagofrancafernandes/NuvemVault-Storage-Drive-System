<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamsAndSharingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testFreePlanEnforcesMaxOneTeam(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('drive.teams.store'), ['name' => 'First Team'])
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->post(route('drive.teams.store'), ['name' => 'Second Team'])
            ->assertSessionHas('error');

        $this->assertSame(1, $user->ownedTeams()->count());
    }

    public function testTeamMemberAddAndRemoveGrantsAndRevokesAccessDynamically(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $team = Team::create(['owner_id' => $owner->id, 'name' => 'Design Team']);
        $folder = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Brand Assets',
        ]);

        DriveShare::create([
            'drive_item_id' => $folder->id,
            'share_type' => ShareType::Team,
            'team_id' => $team->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        // Before joining team: forbidden
        $this->actingAs($member)
            ->get(route('drive.folder.show', $folder->uuid))
            ->assertForbidden();

        // Owner adds member to team -> immediately gains access
        $this->actingAs($owner)
            ->post(route('drive.teams.members.store', $team->id), [
                'email' => $member->email,
                'role' => 'member',
            ])
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->get(route('drive.folder.show', $folder->uuid))
            ->assertOk();

        // Owner removes member from team -> immediately loses access
        $this->actingAs($owner)
            ->delete(route('drive.teams.members.destroy', [$team->id, $member->id]))
            ->assertSessionHas('success');

        $this->actingAs($member)
            ->get(route('drive.folder.show', $folder->uuid))
            ->assertForbidden();
    }

    public function testRegularTeamMemberCannotAddMembersOrDeleteTeam(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $target = User::factory()->create();

        $team = Team::create(['owner_id' => $owner->id, 'name' => 'Product']);
        $team->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)
            ->post(route('drive.teams.members.store', $team->id), [
                'email' => $target->email,
                'role' => 'member',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('drive.teams.destroy', $team->id))
            ->assertForbidden();
    }

    public function testOnlyOwnerCanCreateUpdateAndRevokeShares(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'strategy.pdf',
        ]);

        $response = $this->actingAs($owner)
            ->postJson(route('drive.items.shares.store', $item->uuid), [
                'share_type' => 'user',
                'email' => $editor->email,
                'permission' => 'editor',
            ])
            ->assertCreated();

        $shareId = (int) $response->json('share.id');

        // Editor cannot manage shares
        $this->actingAs($editor)
            ->patchJson(route('drive.items.shares.update', [$item->uuid, $shareId]), [
                'permission' => 'viewer',
            ])
            ->assertForbidden();

        $this->actingAs($editor)
            ->deleteJson(route('drive.items.shares.destroy', [$item->uuid, $shareId]))
            ->assertForbidden();

        // Owner can update and revoke
        $this->actingAs($owner)
            ->patchJson(route('drive.items.shares.update', [$item->uuid, $shareId]), [
                'permission' => 'commenter',
            ])
            ->assertOk();

        $this->actingAs($owner)
            ->deleteJson(route('drive.items.shares.destroy', [$item->uuid, $shareId]))
            ->assertOk();

        $this->assertNotNull(DriveShare::findOrFail($shareId)->revoked_at);
    }
}
