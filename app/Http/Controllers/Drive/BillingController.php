<?php

namespace App\Http\Controllers\Drive;

use App\Http\Controllers\Controller;
use App\Models\LifetimeStoragePurchase;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\LifetimePricingService;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request, QuotaService $quota, LifetimePricingService $pricing): Response
    {
        $user = $request->user();
        $activeSubscription = $user->activeSubscription()->with('plan')->first();

        return Inertia::render('Drive/Billing', [
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'activeSubscription' => $activeSubscription ? [
                'id' => $activeSubscription->id,
                'plan_slug' => $activeSubscription->plan?->slug,
                'status' => $activeSubscription->status,
                'current_period_end' => $activeSubscription->current_period_end?->toIso8601String(),
            ] : null,
            'quota' => $quota->summary($user),
            'lifetimePresets' => $pricing->presets(),
            'lifetimeConfig' => [
                'price_per_gb_cents' => config('nuvemvault.lifetime_storage.price_per_gb_cents', 200),
                'min_mb' => config('nuvemvault.lifetime_storage.min_mb', 500),
                'discount_tiers' => config('nuvemvault.lifetime_storage.discount_tiers', []),
            ],
            'lifetimeHistory' => $user->lifetimePurchases()->latest()->limit(15)->get(),
        ]);
    }

    public function subscribe(Request $request, PaymentGatewayInterface $gateway): RedirectResponse
    {
        if ($request->user()->isDemo()) {
            return back()->with(
                'error',
                app()->getLocale() === 'pt-BR'
                    ? 'Alteração de plano desabilitada para contas de demonstração.'
                    : 'Plan changes are disabled for demo accounts.'
            );
        }

        $validated = $request->validate([
            'plan_slug' => ['required', 'string', 'exists:plans,slug'],
        ]);

        $user = $request->user();
        $plan = Plan::where('slug', $validated['plan_slug'])->firstOrFail();

        $paymentRef = null;

        if ($plan->monthly_price_cents > 0) {
            $charge = $gateway->chargeSubscription($user, $plan);
            $paymentRef = $charge['reference'];
        }

        $user->subscriptions()->where('status', 'active')->update([
            'status' => 'canceled',
            'canceled_at' => now(),
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => $plan->monthly_price_cents > 0 ? now()->addMonth() : null,
            'payment_reference' => $paymentRef,
        ]);

        return back()->with('success', app()->getLocale() === 'pt-BR'
            ? "Plano {$plan->name_pt} ativado com sucesso!"
            : "{$plan->name_en} plan activated successfully!");
    }

    public function purchaseLifetime(
        Request $request,
        LifetimePricingService $pricing,
        PaymentGatewayInterface $gateway
    ): RedirectResponse {
        if ($request->user()->isDemo()) {
            return back()->with(
                'error',
                app()->getLocale() === 'pt-BR'
                    ? 'Compra de espaço vitalício desabilitada para contas de demonstração.'
                    : 'Lifetime storage purchases are disabled for demo accounts.'
            );
        }

        $minMb = (int) config('nuvemvault.lifetime_storage.min_mb', 500);

        $validated = $request->validate([
            'megabytes' => ['required', 'integer', "min:{$minMb}", 'max:1048576'],
        ]);

        $quote = $pricing->calculateFromMb((int) $validated['megabytes']);
        $user = $request->user();

        $charge = $gateway->chargeLifetimeStorage($user, $quote['total_cents'], $quote['megabytes'], $quote['currency']);

        LifetimeStoragePurchase::create([
            'user_id' => $user->id,
            'bytes_added' => $quote['bytes'],
            'unit_price_cents' => $quote['unit_price_cents'],
            'discount_percent' => $quote['discount_percent'],
            'total_price_cents' => $quote['total_cents'],
            'currency' => $quote['currency'],
            'source' => 'checkout',
            'payment_reference' => $charge['reference'],
        ]);

        $user->increment('lifetime_storage_bytes', $quote['bytes']);

        return back()->with('success', app()->getLocale() === 'pt-BR'
            ? "Espaço vitalício (+{$quote['gigabytes']} GB) adicionado permanentemente à sua conta!"
            : "Lifetime storage (+{$quote['gigabytes']} GB) permanently added to your account!");
    }
}
