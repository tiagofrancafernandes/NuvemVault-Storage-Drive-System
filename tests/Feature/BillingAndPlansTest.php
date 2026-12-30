<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Services\QuotaService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAndPlansTest extends TestCase
{
    use RefreshDatabase;

    protected const BYTES_PER_MB = 1024 * 1024;
    protected const LIFETIME_FIFTEEN_GB_MB = 15 * 1024;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
    }

    public function testHomepageRendersSuccessfullyWithActivePlans(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
    }

    public function testSubscribingToNewPlanCancelsPreviousActiveSubscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('drive.billing.subscribe'), ['plan_slug' => 'starter'])
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->post(route('drive.billing.subscribe'), ['plan_slug' => 'pro'])
            ->assertSessionHas('success');

        $starterId = Plan::where('slug', 'starter')->value('id');
        $proId = Plan::where('slug', 'pro')->value('id');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $starterId,
            'status' => 'canceled',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $proId,
            'status' => 'active',
        ]);
    }

    public function testPurchasingLifetimeStorageAppliesDiscountAndPersistsAfterDowngrade(): void
    {
        $user = User::factory()->create();
        $expectedBytes = static::LIFETIME_FIFTEEN_GB_MB * static::BYTES_PER_MB;

        $this->actingAs($user)
            ->post(route('drive.billing.lifetime'), ['megabytes' => static::LIFETIME_FIFTEEN_GB_MB])
            ->assertSessionHas('success');

        $this->assertSame($expectedBytes, (int) $user->fresh()->lifetime_storage_bytes);

        $this->assertDatabaseHas('lifetime_storage_purchases', [
            'user_id' => $user->id,
            'bytes_added' => $expectedBytes,
            'discount_percent' => 20,
            'source' => 'checkout',
        ]);

        // Downgrade to free plan and verify lifetime storage remains stacked
        $this->actingAs($user)
            ->post(route('drive.billing.subscribe'), ['plan_slug' => 'free'])
            ->assertSessionHas('success');

        $freeBytes = (int) Plan::where('slug', 'free')->value('storage_bytes');
        $totalQuota = app(QuotaService::class)->getTotalQuotaBytes($user->fresh());

        $this->assertSame($freeBytes + $expectedBytes, $totalQuota);
    }

    public function testLifetimeStoragePurchaseRejectsValueBelowMinimum(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('drive.billing.lifetime'), ['megabytes' => 200])
            ->assertSessionHasErrors('megabytes');

        $this->assertSame(0, (int) $user->fresh()->lifetime_storage_bytes);
    }
}
