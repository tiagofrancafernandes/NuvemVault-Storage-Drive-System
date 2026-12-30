<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DriveItemType;
use App\Enums\UserRole;
use App\Models\DriveItem;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\InitialUsersSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeedersAndDemoUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function testPlanSeederCreatesFourPlansIdempotently(): void
    {
        $this->seed(PlanSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->assertSame(4, Plan::count());
        $this->assertDatabaseHas('plans', ['slug' => 'free']);
        $this->assertDatabaseHas('plans', ['slug' => 'starter']);
        $this->assertDatabaseHas('plans', ['slug' => 'pro']);
        $this->assertDatabaseHas('plans', ['slug' => 'business']);
    }

    public function testInitialUsersSeederCreatesOnlySuperadminAccount(): void
    {
        $this->seed([PlanSeeder::class, InitialUsersSeeder::class]);

        $this->assertSame(1, User::count());

        $admin = User::where('email', 'admin@mail.com')->firstOrFail();

        $this->assertSame(UserRole::Superadmin, $admin->role);
        $this->assertFalse($admin->isDemo());
        $this->assertTrue(Hash::check('power@123', $admin->password));
    }

    public function testDemoDataSeederCreatesRealFilesAndResetsPreviousDemoData(): void
    {
        $this->seed([PlanSeeder::class, DemoDataSeeder::class]);

        $demo = User::where('email', 'demo@mail.com')->firstOrFail();

        $this->assertTrue($demo->isDemo());
        $this->assertTrue(Hash::check('password', $demo->password));

        $initialFile = DriveItem::where('owner_id', $demo->id)
            ->where('type', DriveItemType::File)
            ->firstOrFail();

        $this->assertTrue(Storage::disk('local')->exists($initialFile->storage_path));

        // Add an extra untrusted file + trashed file owned by demo user
        $extraPath = "drive/{$demo->id}/untrusted.txt";
        Storage::disk('local')->put($extraPath, 'untrusted');
        $extra = DriveItem::create([
            'owner_id' => $demo->id,
            'type' => DriveItemType::File,
            'name' => 'untrusted.txt',
            'storage_disk' => 'local',
            'storage_path' => $extraPath,
        ]);

        $trashedPath = "drive/{$demo->id}/old-trash.txt";
        Storage::disk('local')->put($trashedPath, 'trash');
        $trashed = DriveItem::create([
            'owner_id' => $demo->id,
            'type' => DriveItemType::File,
            'name' => 'old-trash.txt',
            'storage_disk' => 'local',
            'storage_path' => $trashedPath,
        ]);
        $trashed->delete();

        // Re-run DemoDataSeeder -> must force-delete DB records and physical files
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseMissing('drive_items', ['id' => $extra->id]);
        $this->assertDatabaseMissing('drive_items', ['id' => $trashed->id]);
        $this->assertFalse(Storage::disk('local')->exists($extraPath));
        $this->assertFalse(Storage::disk('local')->exists($trashedPath));
        $this->assertSame(4, DriveItem::where('owner_id', $demo->id)->where('type', DriveItemType::File)->count());
    }

    public function testDemoUserCannotChangePlanOrPurchaseLifetimeOrForceDeleteTrash(): void
    {
        $this->seed([PlanSeeder::class, DemoDataSeeder::class]);
        $demo = User::where('email', 'demo@mail.com')->firstOrFail();

        $this->actingAs($demo)
            ->post(route('drive.billing.subscribe'), ['plan_slug' => 'business'])
            ->assertSessionHas('error');

        $this->actingAs($demo)
            ->post(route('drive.billing.lifetime'), ['megabytes' => 1024])
            ->assertSessionHas('error');

        $file = DriveItem::where('owner_id', $demo->id)
            ->where('type', DriveItemType::File)
            ->firstOrFail();

        // Soft delete and restore remain allowed
        $this->actingAs($demo)
            ->delete(route('drive.items.destroy', $file->uuid))
            ->assertSessionHas('success');

        $this->actingAs($demo)
            ->delete(route('drive.trash.force', $file->uuid))
            ->assertSessionHas('error');

        $this->actingAs($demo)
            ->delete(route('drive.trash.empty'))
            ->assertSessionHas('error');

        $this->assertSoftDeleted('drive_items', ['id' => $file->id]);

        $this->actingAs($demo)
            ->post(route('drive.trash.restore', $file->uuid))
            ->assertSessionHas('success');

        $this->assertNull($file->fresh()->deleted_at);
    }

    public function testDemoUserUploadRestrictionsBlockDangerousExtensionsAndOversizeFiles(): void
    {
        $this->seed([PlanSeeder::class, DemoDataSeeder::class]);
        $demo = User::where('email', 'demo@mail.com')->firstOrFail();

        $exeFile = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');
        $this->actingAs($demo)
            ->post(route('drive.items.upload'), ['files' => [$exeFile]])
            ->assertSessionHasErrors('files.0');

        $oversizePdf = UploadedFile::fake()->create('huge.pdf', 6 * 1024, 'application/pdf');
        $this->actingAs($demo)
            ->post(route('drive.items.upload'), ['files' => [$oversizePdf]])
            ->assertSessionHasErrors('files.0');

        $validPdf = UploadedFile::fake()->create('allowed.pdf', 512, 'application/pdf');
        $this->actingAs($demo)
            ->post(route('drive.items.upload'), ['files' => [$validPdf]])
            ->assertSessionHas('success');
    }

    public function testRegularUserIsNotRestrictedByDemoRules(): void
    {
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create(['is_demo' => false]);

        $this->actingAs($user)
            ->post(route('drive.billing.subscribe'), ['plan_slug' => 'starter'])
            ->assertSessionHas('success');

        $file = UploadedFile::fake()->create('script.sh', 10, 'text/x-shellscript');
        $this->actingAs($user)
            ->post(route('drive.items.upload'), ['files' => [$file]])
            ->assertSessionHas('success');
    }
}
