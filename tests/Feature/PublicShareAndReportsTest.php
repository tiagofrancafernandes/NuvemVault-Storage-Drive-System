<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AbuseCategory;
use App\Enums\DriveItemType;
use App\Enums\SharePermission;
use App\Enums\ShareType;
use App\Models\DriveItem;
use App\Models\DriveShare;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicShareAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Storage::fake('local');
    }

    public function testActivePublicLinkAllowsViewAndStreamWhileRevokedExpiredOrQuarantinedReturn404(): void
    {
        $owner = User::factory()->create();
        $path = 'drive/public-file.txt';
        Storage::disk('local')->put($path, 'public data');

        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'public-file.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 11,
            'storage_disk' => 'local',
            'storage_path' => $path,
        ]);

        $share = DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::PublicLink,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $this->get(route('share.show', $share->token))->assertOk();
        $this->get(route('share.stream', $share->token))->assertOk();

        // Quarantined item returns 404
        $item->update(['is_quarantined' => true]);
        $this->get(route('share.show', $share->token))->assertNotFound();

        // Expired link returns 404
        $item->update(['is_quarantined' => false]);
        $share->update(['expires_at' => now()->subMinute()]);
        $this->get(route('share.show', $share->token))->assertNotFound();

        // Revoked link returns 404
        $share->update(['expires_at' => null, 'revoked_at' => now()]);
        $this->get(route('share.show', $share->token))->assertNotFound();
    }

    public function testPublicLinkCommentsEnforcePermissionAndGuestName(): void
    {
        $owner = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'feedback.pdf',
        ]);

        $viewerShare = DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::PublicLink,
            'permission' => SharePermission::Viewer,
            'created_by_id' => $owner->id,
        ]);

        $this->post(route('share.comments.store', $viewerShare->token), [
            'guest_name' => 'Visitor',
            'body' => 'Blocked comment',
        ])->assertForbidden();

        $commentShare = DriveShare::create([
            'drive_item_id' => $item->id,
            'share_type' => ShareType::PublicLink,
            'permission' => SharePermission::Commenter,
            'created_by_id' => $owner->id,
        ]);

        // Guest missing name fails validation
        $this->post(route('share.comments.store', $commentShare->token), [
            'body' => 'Missing name',
        ])->assertSessionHasErrors('guest_name');

        // Guest with name succeeds
        $this->post(route('share.comments.store', $commentShare->token), [
            'guest_name' => 'External Reviewer',
            'guest_email' => 'reviewer@example.com',
            'body' => 'Approved!',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('drive_comments', [
            'drive_item_id' => $item->id,
            'guest_name' => 'External Reviewer',
            'body' => 'Approved!',
        ]);
    }

    public function testAbuseReportValidatesAndLinksOptionalItem(): void
    {
        $owner = User::factory()->create();
        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'reported.pdf',
        ]);

        $this->post(route('report.store'), [
            'reporter_name' => 'Reporter',
            'reporter_email' => 'reporter@example.com',
            'category' => 'invalid-category',
            'description' => 'short',
        ])->assertSessionHasErrors(['category', 'description']);

        $this->post(route('report.store'), [
            'reporter_name' => 'DMCA Agent',
            'reporter_email' => 'dmca@example.com',
            'category' => AbuseCategory::Copyright->value,
            'description' => 'This file infringes registered copyright material.',
            'evidence_url' => 'https://example.com/notice',
            'item_uuid' => $item->uuid,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('abuse_reports', [
            'drive_item_id' => $item->id,
            'category' => AbuseCategory::Copyright->value,
            'status' => 'open',
        ]);
    }
}
