<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanManagementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Plans', [
            'plans' => Plan::withCount('subscriptions')->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:60', 'unique:plans,slug'],
            'name_pt' => ['required', 'string', 'max:100'],
            'name_en' => ['required', 'string', 'max:100'],
            'storage_gb' => ['required', 'numeric', 'min:0.5'],
            'monthly_price_cents' => ['required', 'integer', 'min:0'],
            'max_teams' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        Plan::create([
            'slug' => $validated['slug'],
            'name_pt' => $validated['name_pt'],
            'name_en' => $validated['name_en'],
            'storage_bytes' => (int) round($validated['storage_gb'] * (1024 ** 3)),
            'monthly_price_cents' => $validated['monthly_price_cents'],
            'currency' => 'BRL',
            'max_teams' => $validated['max_teams'] ?? null,
            'is_featured' => $validated['is_featured'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => Plan::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Plano criado.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name_pt' => ['required', 'string', 'max:100'],
            'name_en' => ['required', 'string', 'max:100'],
            'storage_gb' => ['required', 'numeric', 'min:0.5'],
            'monthly_price_cents' => ['required', 'integer', 'min:0'],
            'max_teams' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $plan->update([
            'name_pt' => $validated['name_pt'],
            'name_en' => $validated['name_en'],
            'storage_bytes' => (int) round($validated['storage_gb'] * (1024 ** 3)),
            'monthly_price_cents' => $validated['monthly_price_cents'],
            'max_teams' => $validated['max_teams'] ?? null,
            'is_featured' => $validated['is_featured'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', 'Plano atualizado.');
    }
}
