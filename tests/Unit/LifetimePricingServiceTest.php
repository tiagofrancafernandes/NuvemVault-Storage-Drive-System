<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\LifetimePricingService;
use Tests\TestCase;

class LifetimePricingServiceTest extends TestCase
{
    protected const MB_PER_GB = 1024;
    protected const BYTES_PER_MB = 1024 * 1024;
    protected const MIN_LIFETIME_MB = 500;
    protected const DISCOUNT_NONE = 0;
    protected const DISCOUNT_5_GB = 10;
    protected const DISCOUNT_15_GB = 20;
    protected const DISCOUNT_30_GB = 25;
    protected const DISCOUNT_50_GB = 35;

    protected LifetimePricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(LifetimePricingService::class);
    }

    public function testAppliesProgressiveVolumeDiscountTiers(): void
    {
        $this->assertSame(static::DISCOUNT_NONE, $this->pricing->calculateFromMb(500)['discount_percent']);
        $this->assertSame(static::DISCOUNT_NONE, $this->pricing->calculateFromMb(1 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_NONE, $this->pricing->calculateFromMb(4999)['discount_percent']);
        $this->assertSame(static::DISCOUNT_5_GB, $this->pricing->calculateFromMb(5 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_5_GB, $this->pricing->calculateFromMb(14 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_15_GB, $this->pricing->calculateFromMb(15 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_15_GB, $this->pricing->calculateFromMb(29 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_30_GB, $this->pricing->calculateFromMb(30 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_30_GB, $this->pricing->calculateFromMb(49 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_50_GB, $this->pricing->calculateFromMb(50 * static::MB_PER_GB)['discount_percent']);
        $this->assertSame(static::DISCOUNT_50_GB, $this->pricing->calculateFromMb(100 * static::MB_PER_GB)['discount_percent']);
    }

    public function testClampsMinimumLifetimeStorageTo500Mb(): void
    {
        $quote = $this->pricing->calculateFromMb(100);

        $this->assertSame(static::MIN_LIFETIME_MB, $quote['megabytes']);
        $this->assertSame(static::MIN_LIFETIME_MB * static::BYTES_PER_MB, $quote['bytes']);
    }

    public function testCalculatesExactSubtotalDiscountAndTotalCents(): void
    {
        $quote = $this->pricing->calculateFromMb(50 * static::MB_PER_GB);
        $expectedSubtotal = 50 * (int) config('nuvemvault.lifetime_storage.price_per_gb_cents');
        $expectedDiscount = (int) round($expectedSubtotal * (static::DISCOUNT_50_GB / 100));

        $this->assertSame($expectedSubtotal, $quote['subtotal_cents']);
        $this->assertSame($expectedDiscount, $quote['discount_cents']);
        $this->assertSame($expectedSubtotal - $expectedDiscount, $quote['total_cents']);
    }

    public function testReturnsAllConfiguredPresets(): void
    {
        $presets = $this->pricing->presets();
        $configured = config('nuvemvault.lifetime_storage.presets_mb');

        $this->assertCount(count($configured), $presets);
        $this->assertSame(500, $presets[0]['megabytes']);
        $this->assertSame(51200, $presets[count($presets) - 1]['megabytes']);
    }
}
