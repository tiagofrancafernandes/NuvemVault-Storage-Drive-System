<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LifetimeStoragePurchase;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request, QuotaService $quota): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $query = User::query()->with(['activeSubscription.plan']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active' || $status === 'suspended') {
            $query->where('status', $status);
        }

        $users = $query->orderByDesc('created_at')
            ->paginate(20)
            ->through(function (User $u) use ($quota) {
                $summary = $quota->summary($u);
                $sub = $u->activeSubscription;

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->role->value,
                    'status' => $u->status,
                    'locale' => $u->locale,
                    'suspended_reason' => $u->suspended_reason,
                    'courtesy_storage_bytes' => $u->courtesy_storage_bytes,
                    'lifetime_storage_bytes' => $u->lifetime_storage_bytes,
                    'quota' => $summary,
                    'subscription' => $sub ? [
                        'id' => $sub->id,
                        'plan_id' => $sub->plan_id,
                        'plan_slug' => $sub->plan?->slug,
                        'current_period_end' => $sub->current_period_end?->format('Y-m-d'),
                    ] : null,
                    'created_at' => $u->created_at?->toIso8601String(),
                ];
            });

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'plans' => Plan::orderBy('sort_order')->get(['id', 'slug', 'name_pt', 'name_en', 'storage_bytes']),
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Você não pode suspender a própria conta.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update([
            'status' => $validated['status'],
            'suspended_at' => $validated['status'] === 'suspended' ? now() : null,
            'suspended_reason' => $validated['status'] === 'suspended' ? ($validated['reason'] ?? null) : null,
        ]);

        return back()->with('success', 'Status do usuário atualizado.');
    }

    public function grantCourtesyStorage(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'megabytes' => ['required', 'integer', 'min:0', 'max:10485760'],
            'mode' => ['required', 'in:add,set'],
        ]);

        $bytes = (int) $validated['megabytes'] * 1024 * 1024;

        if ($validated['mode'] === 'set') {
            $user->update(['courtesy_storage_bytes' => $bytes]);
        } else {
            $user->increment('courtesy_storage_bytes', $bytes);
        }

        return back()->with('success', 'Armazenamento cortesia atualizado.');
    }

    public function updateSubscription(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'current_period_end' => ['nullable', 'date'],
        ]);

        $user->subscriptions()->where('status', 'active')->update([
            'status' => 'canceled',
            'canceled_at' => now(),
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $validated['plan_id'],
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => $validated['current_period_end'] ?? null,
            'granted_by_admin_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Assinatura e data de renovação atualizadas.');
    }

    public function grantLifetimeStorage(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'megabytes' => ['required', 'integer', 'min:100', 'max:10485760'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bytes = (int) $validated['megabytes'] * 1024 * 1024;

        LifetimeStoragePurchase::create([
            'user_id' => $user->id,
            'bytes_added' => $bytes,
            'unit_price_cents' => 0,
            'discount_percent' => 100,
            'total_price_cents' => 0,
            'currency' => 'BRL',
            'source' => 'admin_grant',
            'granted_by_admin_id' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        $user->increment('lifetime_storage_bytes', $bytes);

        return back()->with('success', 'Espaço vitalício concedido manualmente.');
    }
}
