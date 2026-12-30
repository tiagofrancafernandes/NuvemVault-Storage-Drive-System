<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\UserRole;
use App\Models\DriveItem;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StreamingAndCachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        Storage::fake('local');
    }

    public function testStreamReturnsCacheSecurityAndInlineHeaders(): void
    {
        $content = 'Hello NuvemVault streaming world!';
        $item = $this->createStoredFile('hello.txt', $content, 'text/plain');

        $response = $this->actingAs($item->owner)
            ->get(route('drive.items.stream', $item->uuid));

        $expectedEtag = '"' . hash('sha256', $content) . '"';

        $response->assertOk();
        $response->assertHeader('Accept-Ranges', 'bytes');
        $response->assertHeader('ETag', $expectedEtag);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function testStreamSupportsHttp206RangeRequests(): void
    {
        $content = str_repeat('0123456789', 10);
        $item = $this->createStoredFile('video.mp4', $content, 'video/mp4');

        $response = $this->actingAs($item->owner)
            ->withHeaders(['Range' => 'bytes=0-9'])
            ->get(route('drive.items.stream', $item->uuid));

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 0-9/' . strlen($content));
        $response->assertHeader('Content-Length', '10');
    }

    public function testStreamReturns304WhenIfNoneMatchMatchesEtag(): void
    {
        $content = 'cached content payload';
        $item = $this->createStoredFile('cached.txt', $content, 'text/plain');
        $etag = '"' . hash('sha256', $content) . '"';

        $response = $this->actingAs($item->owner)
            ->withHeaders(['If-None-Match' => $etag])
            ->get(route('drive.items.stream', $item->uuid));

        $response->assertStatus(304);
    }

    public function testStreamReturns416OnInvalidRange(): void
    {
        $content = 'short';
        $item = $this->createStoredFile('short.txt', $content, 'text/plain');

        $response = $this->actingAs($item->owner)
            ->withHeaders(['Range' => 'bytes=500-999'])
            ->get(route('drive.items.stream', $item->uuid));

        $response->assertStatus(416);
    }

    public function testDownloadReturnsAttachmentDisposition(): void
    {
        $item = $this->createStoredFile('report.pdf', 'pdf-bytes', 'application/pdf');

        $response = $this->actingAs($item->owner)
            ->get(route('drive.items.download', $item->uuid));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function testUnauthorizedUserAndQuarantinedItemAreBlocked(): void
    {
        $stranger = User::factory()->create();
        $superadmin = User::factory()->create(['role' => UserRole::Superadmin]);
        $item = $this->createStoredFile('private.pdf', 'secret', 'application/pdf');

        $this->actingAs($stranger)
            ->get(route('drive.items.stream', $item->uuid))
            ->assertForbidden();

        $item->update(['is_quarantined' => true]);

        $this->actingAs($item->owner)
            ->get(route('drive.items.stream', $item->uuid))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->get(route('drive.items.stream', $item->uuid))
            ->assertOk();
    }

    protected function createStoredFile(string $name, string $content, string $mimeType): DriveItem
    {
        $owner = User::factory()->create();
        $path = "drive/{$owner->id}/{$name}";
        Storage::disk('local')->put($path, $content);

        return DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => $name,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($content),
            'storage_disk' => 'local',
            'storage_path' => $path,
            'sha256_hash' => hash('sha256', $content),
        ]);
    }
}
