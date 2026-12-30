<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\UserRole;
use App\Enums\VirusStatus;
use App\Jobs\ScanDriveItemForViruses;
use App\Models\DriveItem;
use App\Models\User;
use App\Models\VirusScan;
use App\Services\ClamAvScannerService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class VirusScanJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testNonAdminCannotTriggerVirusScan(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $item = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'doc.pdf',
        ]);

        $this->actingAs($user)
            ->post(route('admin.virus-scans.run'), [
                'item_uuid' => $item->uuid,
                'sync' => true,
            ])
            ->assertForbidden();
    }

    public function testJobMarksCleanFileAsClean(): void
    {
        $owner = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'safe.pdf',
        ]);

        $scan = VirusScan::create([
            'drive_item_id' => $file->id,
            'scope' => 'file',
            'engine' => 'clamscan',
            'status' => 'queued',
        ]);

        $mockScanner = Mockery::mock(ClamAvScannerService::class);
        $mockScanner->shouldReceive('scanFile')
            ->once()
            ->andReturn([
                'status' => VirusStatus::Clean,
                'signature' => null,
                'output' => 'OK',
            ]);

        (new ScanDriveItemForViruses($scan))->handle($mockScanner);

        $scan->refresh();
        $this->assertSame('clean', $scan->status);
        $this->assertSame(1, $scan->files_scanned);
        $this->assertSame(0, $scan->threats_found);
        $this->assertNotNull($scan->finished_at);
    }

    public function testJobRecordsSignatureAndQuarantinesInfectedFile(): void
    {
        $owner = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'eicar.com',
        ]);

        $scan = VirusScan::create([
            'drive_item_id' => $file->id,
            'scope' => 'file',
            'engine' => 'clamscan',
            'status' => 'queued',
        ]);

        $mockScanner = Mockery::mock(ClamAvScannerService::class);
        $mockScanner->shouldReceive('scanFile')
            ->once()
            ->andReturnUsing(function (DriveItem $item): array {
                $item->update([
                    'virus_status' => VirusStatus::Infected,
                    'is_quarantined' => true,
                ]);

                return [
                    'status' => VirusStatus::Infected,
                    'signature' => 'Eicar-Signature',
                    'output' => 'eicar.com: Eicar-Signature FOUND',
                ];
            });

        (new ScanDriveItemForViruses($scan))->handle($mockScanner);

        $scan->refresh();
        $this->assertSame('infected', $scan->status);
        $this->assertSame(1, $scan->files_scanned);
        $this->assertSame(1, $scan->threats_found);
        $this->assertSame('Eicar-Signature', $scan->signature);
        $this->assertTrue($file->fresh()->is_quarantined);
    }

    public function testJobScansFolderRecursively(): void
    {
        $owner = User::factory()->create();
        $root = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::Folder,
            'name' => 'Root Folder',
        ]);
        $nested = DriveItem::create([
            'owner_id' => $owner->id,
            'parent_id' => $root->id,
            'type' => DriveItemType::Folder,
            'name' => 'Sub Folder',
        ]);

        DriveItem::create([
            'owner_id' => $owner->id,
            'parent_id' => $root->id,
            'type' => DriveItemType::File,
            'name' => 'a.pdf',
        ]);
        DriveItem::create([
            'owner_id' => $owner->id,
            'parent_id' => $nested->id,
            'type' => DriveItemType::File,
            'name' => 'b.pdf',
        ]);

        $scan = VirusScan::create([
            'drive_item_id' => $root->id,
            'scope' => 'folder',
            'engine' => 'clamscan',
            'status' => 'queued',
        ]);

        $mockScanner = Mockery::mock(ClamAvScannerService::class);
        $mockScanner->shouldReceive('scanFile')
            ->twice()
            ->andReturn([
                'status' => VirusStatus::Clean,
                'signature' => null,
                'output' => 'OK',
            ]);

        (new ScanDriveItemForViruses($scan))->handle($mockScanner);

        $scan->refresh();
        $this->assertSame('clean', $scan->status);
        $this->assertSame(2, $scan->files_scanned);
        $this->assertSame(VirusStatus::Clean, $root->fresh()->virus_status);
    }

    public function testJobMarksScanFailedWhenScannerReturnsError(): void
    {
        $owner = User::factory()->create();
        $file = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'broken.bin',
        ]);

        $scan = VirusScan::create([
            'drive_item_id' => $file->id,
            'scope' => 'file',
            'engine' => 'clamscan',
            'status' => 'queued',
        ]);

        $mockScanner = Mockery::mock(ClamAvScannerService::class);
        $mockScanner->shouldReceive('scanFile')
            ->once()
            ->andReturn([
                'status' => VirusStatus::Error,
                'signature' => null,
                'output' => 'clamscan error',
            ]);

        (new ScanDriveItemForViruses($scan))->handle($mockScanner);

        $this->assertSame('failed', $scan->fresh()->status);
    }
}
