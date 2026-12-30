<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveComment;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriveCommentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testAuthorCanEditCommentStripsTagsAndSetsEditedAt(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $file = $this->createSharedFile($owner, $author, SharePermission::Commenter);

        $comment = DriveComment::create([
            'drive_item_id' => $file->id,
            'user_id' => $author->id,
            'body' => 'Initial note',
        ]);

        $response = $this->actingAs($author)
            ->patchJson(route('drive.items.comments.update', [$file->uuid, $comment->id]), [
                'body' => '<script>alert(1)</script>**Updated** note',
            ])
            ->assertOk()
            ->assertJsonPath('comment.body', 'alert(1)**Updated** note')
            ->assertJsonPath('comment.can_edit', true);

        $this->assertNotNull($response->json('comment.edited_at'));
        $this->assertNotNull($comment->fresh()->edited_at);
    }

    public function testNonAuthorCannotEditOrDeleteComment(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $file = $this->createSharedFile($owner, $author, SharePermission::Commenter);

        $comment = DriveComment::create([
            'drive_item_id' => $file->id,
            'user_id' => $author->id,
            'body' => 'Author comment',
        ]);

        $this->actingAs($owner)
            ->patchJson(route('drive.items.comments.update', [$file->uuid, $comment->id]), [
                'body' => 'Tampered',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson(route('drive.items.comments.destroy', [$file->uuid, $comment->id]))
            ->assertForbidden();
    }

    public function testAuthorCanSoftDeleteOwnComment(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $file = $this->createSharedFile($owner, $author, SharePermission::Commenter);

        $comment = DriveComment::create([
            'drive_item_id' => $file->id,
            'user_id' => $author->id,
            'body' => 'To be removed',
        ]);

        $this->actingAs($author)
            ->deleteJson(route('drive.items.comments.destroy', [$file->uuid, $comment->id]))
            ->assertOk();

        $this->assertSoftDeleted('drive_comments', ['id' => $comment->id]);
    }

    public function testOnlyFileOwnerCanHideCommentAndHiddenCommentIsVisibleOnlyToAuthorAndOwner(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $thirdParty = User::factory()->create();
        $file = $this->createSharedFile($owner, $author, SharePermission::Commenter);

        DriveShare::create([
            'drive_item_id' => $file->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $thirdParty->id,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $comment = DriveComment::create([
            'drive_item_id' => $file->id,
            'user_id' => $author->id,
            'body' => 'Private discussion',
        ]);

        // Author cannot hide
        $this->actingAs($author)
            ->patchJson(route('drive.items.comments.visibility', [$file->uuid, $comment->id]))
            ->assertForbidden();

        // Owner hides comment
        $this->actingAs($owner)
            ->patchJson(route('drive.items.comments.visibility', [$file->uuid, $comment->id]))
            ->assertOk()
            ->assertJsonPath('comment.is_hidden', true);

        // Owner sees it
        $this->actingAs($owner)
            ->getJson(route('drive.items.comments.index', $file->uuid))
            ->assertOk()
            ->assertJsonCount(1, 'comments');

        // Author still sees it
        $this->actingAs($author)
            ->getJson(route('drive.items.comments.index', $file->uuid))
            ->assertOk()
            ->assertJsonCount(1, 'comments');

        // Third party does NOT see it
        $this->actingAs($thirdParty)
            ->getJson(route('drive.items.comments.index', $file->uuid))
            ->assertOk()
            ->assertJsonCount(0, 'comments');
    }

    public function testCommentsPaginationAndSorting(): void
    {
        $owner = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'paginated.pdf',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            DriveComment::create([
                'drive_item_id' => $file->id,
                'user_id' => $owner->id,
                'body' => "Comment {$i}",
            ]);
        }

        // Latest 2 in cascade order: [Comment 4, Comment 5]
        $latest = $this->actingAs($owner)
            ->getJson(route('drive.items.comments.index', [
                'item' => $file->uuid,
                'sort' => 'latest',
                'limit' => 2,
                'offset' => 0,
            ]))
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('has_more', true);

        $this->assertSame(['Comment 4', 'Comment 5'], collect($latest->json('comments'))->pluck('body')->all());

        // Oldest 2: [Comment 1, Comment 2]
        $oldest = $this->actingAs($owner)
            ->getJson(route('drive.items.comments.index', [
                'item' => $file->uuid,
                'sort' => 'oldest',
                'limit' => 2,
                'offset' => 0,
            ]))
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('has_more', true);

        $this->assertSame(['Comment 1', 'Comment 2'], collect($oldest->json('comments'))->pluck('body')->all());
    }

    protected function createSharedFile(User $owner, User $grantee, SharePermission $permission): DriveItem
    {
        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'notes.pdf',
        ]);

        DriveShare::create([
            'drive_item_id' => $file->id,
            'share_type' => ShareType::User,
            'grantee_user_id' => $grantee->id,
            'permission' => $permission,
            'created_by_id' => $owner->id,
        ]);

        return $file;
    }
}
