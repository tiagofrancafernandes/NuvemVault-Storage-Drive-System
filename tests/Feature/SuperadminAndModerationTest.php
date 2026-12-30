<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AbuseCategory;
use App\Enums\AbuseStatus;
use App\Enums\DriveItemType;
use App\Enums\UserRole;
use App\Models\AbuseReport;
use App\Models\DriveItem;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminAndModerationTest extends TestCase
{
    use RefreshDatabase;

    protected const BYTES_PER_MB = 1024 * 1024;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testGuestsAndRegularUsersCannotAccessAdminRoutes(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.plans.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.virus-scans.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function testSuperadminCannotSuspendSelfAndCanSuspendAndReactivateOthers(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin->id), ['status' => 'suspended'])
            ->assertSessionHas('error');

        $this->assertSame('active', $admin->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user->id), [
                'status' => 'suspended',
                'reason' => 'Terms violation',
            ])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('suspended', $user->status);
        $this->assertNotNull($user->suspended_at);
        $this->assertSame('Terms violation', $user->suspended_reason);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $user->id), ['status' => 'active'])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('active', $user->status);
        $this->assertNull($user->suspended_at);
    }

    public function testCourtesyStorageSupportsAddAndSetModes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $user = User::factory()->create(['courtesy_storage_bytes' => 0]);

        $this->actingAs($admin)
            ->post(route('admin.users.storage', $user->id), [
                'megabytes' => 1024,
                'mode' => 'add',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1024 * static::BYTES_PER_MB, (int) $user->fresh()->courtesy_storage_bytes);

        $this->actingAs($admin)
            ->post(route('admin.users.storage', $user->id), [
                'megabytes' => 512,
                'mode' => 'set',
            ])
            ->assertSessionHas('success');

        $this->assertSame(512 * static::BYTES_PER_MB, (int) $user->fresh()->courtesy_storage_bytes);
    }

    public function testManualLifetimeGrantAndSubscriptionOverride(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $user = User::factory()->create();
        $businessPlan = Plan::where('slug', 'business')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.users.lifetime', $user->id), [
                'megabytes' => 2048,
                'notes' => 'VIP grant',
            ])
            ->assertSessionHas('success');

        $this->assertSame(2048 * static::BYTES_PER_MB, (int) $user->fresh()->lifetime_storage_bytes);
        $this->assertDatabaseHas('lifetime_storage_purchases', [
            'user_id' => $user->id,
            'source' => 'admin_grant',
            'granted_by_admin_id' => $admin->id,
        ]);

        $renewalDate = now()->addMonths(6)->format('Y-m-d');

        $this->actingAs($admin)
            ->patch(route('admin.users.subscription', $user->id), [
                'plan_id' => $businessPlan->id,
                'current_period_end' => $renewalDate,
            ])
            ->assertSessionHas('success');

        $activeSub = $user->activeSubscription()->firstOrFail();
        $this->assertSame($businessPlan->id, $activeSub->plan_id);
        $this->assertSame($renewalDate, $activeSub->current_period_end?->format('Y-m-d'));
    }

    public function testPlanCreationAndUpdate(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);

        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [
                'slug' => 'enterprise-custom',
                'name_pt' => 'Enterprise',
                'name_en' => 'Enterprise',
                'storage_gb' => 1000,
                'monthly_price_cents' => 29900,
                'is_active' => true,
            ])
            ->assertSessionHas('success');

        $plan = Plan::where('slug', 'enterprise-custom')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.plans.update', $plan->id), [
                'name_pt' => 'Enterprise Plus',
                'name_en' => 'Enterprise Plus',
                'storage_gb' => 2000,
                'monthly_price_cents' => 39900,
                'is_active' => false,
            ])
            ->assertSessionHas('success');

        $plan->refresh();
        $this->assertSame('Enterprise Plus', $plan->name_pt);
        $this->assertFalse($plan->is_active);
    }

    public function testReportModerationCanResolveAndQuarantineItem(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $owner = User::factory()->create();

        $item = DriveItem::create([
            'owner_id' => $owner->id,
            'type' => DriveItemType::File,
            'name' => 'violating.pdf',
            'is_quarantined' => false,
        ]);

        $report = AbuseReport::create([
            'drive_item_id' => $item->id,
            'reporter_name' => 'Copyright Owner',
            'reporter_email' => 'legal@example.com',
            'category' => AbuseCategory::Copyright,
            'description' => 'Unauthorized distribution of copyrighted work.',
            'status' => AbuseStatus::Open,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reports.update', $report->id), [
                'status' => AbuseStatus::Resolved->value,
                'resolution_notes' => 'File quarantined pending appeal.',
                'quarantine_item' => true,
            ])
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(AbuseStatus::Resolved, $report->status);
        $this->assertNotNull($report->resolved_at);
        $this->assertTrue($item->fresh()->is_quarantined);
    }
}
