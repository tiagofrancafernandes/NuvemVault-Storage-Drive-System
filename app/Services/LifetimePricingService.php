<?php

namespace App\Services;

class LifetimePricingService
{
    public function calculateFromMb(int $megabytes): array
    {
        $minMb = (int) config('nuvemvault.lifetime_storage.min_mb', 500);
        $megabytes = max($minMb, $megabytes);

        $gb = $megabytes / 1024;
        $bytes = $megabytes * 1024 * 1024;
        $pricePerGbCents = (int) config('nuvemvault.lifetime_storage.price_per_gb_cents', 200);

        $discountPercent = $this->resolveDiscountPercent($gb);
        $subtotalCents = (int) round($gb * $pricePerGbCents);
        $discountCents = (int) round($subtotalCents * ($discountPercent / 100));
        $totalCents = max(0, $subtotalCents - $discountCents);

        return [
            'megabytes' => $megabytes,
            'gigabytes' => round($gb, 2),
            'bytes' => $bytes,
            'unit_price_cents' => $pricePerGbCents,
            'subtotal_cents' => $subtotalCents,
            'discount_percent' => $discountPercent,
            'discount_cents' => $discountCents,
            'total_cents' => $totalCents,
            'currency' => config('nuvemvault.lifetime_storage.currency', 'BRL'),
        ];
    }

    public function resolveDiscountPercent(float $gigabytes): int
    {
        $tiers = config('nuvemvault.lifetime_storage.discount_tiers', []);

        usort($tiers, fn (array $a, array $b) => $b['min_gb'] <=> $a['min_gb']);

        foreach ($tiers as $tier) {
            if ($gigabytes >= $tier['min_gb']) {
                return (int) $tier['discount_percent'];
            }
        }

        return 0;
    }

    public function presets(): array
    {
        $presetsMb = config('nuvemvault.lifetime_storage.presets_mb', [500, 1024, 1536, 3072, 5120, 15360, 30720, 51200]);

        return array_map(fn (int $mb) => $this->calculateFromMb($mb), $presetsMb);
    }
}
