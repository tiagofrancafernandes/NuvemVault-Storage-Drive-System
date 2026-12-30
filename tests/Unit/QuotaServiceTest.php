<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DriveItemType;
use App\Models\DriveItem;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\QuotaService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotaServiceTest extends TestCase
{
    use RefreshDatabase;

    protected const BYTES_PER_GB = 1024 ** 3;

    protected QuotaService $quota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $this->quota = app(QuotaService::class);
    }

    public function testFallsBackToFreePlanWhenUserHasNoActiveSubscription(): void
    {
        $user = User::factory()->create();

        $plan = $this->quota->getActivePlan($user);

        $this->assertSame('free', $plan->slug);
    }

    public function testFallsBackToFreePlanWhenSubscriptionIsExpired(): void
    {
        $user = User::factory()->create();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $proPlan->id,
            'status' => 'active',
            'current_period_start' => now()->subMonths(2),
            'current_period_end' => now()->subDay(),
        ]);

        $plan = $this->quota->getActivePlan($user);

        $this->assertSame('free', $plan->slug);
    }

    public function testTotalQuotaSumsPlanLifetimeAndCourtesyBytes(): void
    {
        $lifetimeBytes = 15 * static::BYTES_PER_GB;
        $courtesyBytes = 2 * static::BYTES_PER_GB;
        $freePlan = Plan::where('slug', 'free')->firstOrFail();

        $user = User::factory()->create([
            'lifetime_storage_bytes' => $lifetimeBytes,
            'courtesy_storage_bytes' => $courtesyBytes,
        ]);

        $expectedTotal = (int) $freePlan->storage_bytes + $lifetimeBytes + $courtesyBytes;

        $this->assertSame($expectedTotal, $this->quota->getTotalQuotaBytes($user));
    }

    public function testUsedBytesIncludesTrashedFilesAndExcludesFoldersAndSymlinks(): void
    {
        $user = User::factory()->create();
        $fileSize = 150000;
        $trashedFileSize = 250000;

        $activeFile = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'active.pdf',
            'size_bytes' => $fileSize,
        ]);

        $trashedFile = DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'trashed.pdf',
            'size_bytes' => $trashedFileSize,
        ]);
        $trashedFile->delete();

        DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Folder,
            'name' => 'folder',
            'size_bytes' => 0,
        ]);

        DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::Symlink,
            'target_item_id' => $activeFile->id,
            'name' => 'shortcut',
            'size_bytes' => 999999,
        ]);

        $this->assertSame($fileSize + $trashedFileSize, $this->quota->getUsedBytes($user));
    }

    public function testCanStoreAndSummaryRespectQuotaBoundaries(): void
    {
        $user = User::factory()->create();
        $freeBytes = (int) Plan::where('slug', 'free')->value('storage_bytes');

        $this->assertTrue($this->quota->canStore($user, $freeBytes));
        $this->assertFalse($this->quota->canStore($user, $freeBytes + 1));

        DriveItem::create([
            'owner_id' => $user->id,
            'type' => DriveItemType::File,
            'name' => 'huge.bin',
            'size_bytes' => $freeBytes + 1000,
        ]);

        $summary = $this->quota->summary($user);

        $this->assertSame(0, $summary['available_bytes']);
        $this->assertSame(100.0, (float) $summary['usage_percent']);
    }
}
