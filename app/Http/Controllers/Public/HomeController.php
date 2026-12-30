<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\LifetimePricingService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(LifetimePricingService $pricing): Response
    {
        $plans = Plan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Public/Home', [
            'plans' => $plans,
            'lifetimePresets' => $pricing->presets(),
            'lifetimeConfig' => [
                'price_per_gb_cents' => config('nuvemvault.lifetime_storage.price_per_gb_cents', 200),
                'min_mb' => config('nuvemvault.lifetime_storage.min_mb', 500),
                'discount_tiers' => config('nuvemvault.lifetime_storage.discount_tiers', []),
            ],
        ]);
    }
}
