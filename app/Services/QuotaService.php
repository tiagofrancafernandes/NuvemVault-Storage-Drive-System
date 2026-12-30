<?php

namespace App\Services;

use App\Enums\DriveItemType;
use App\Models\DriveItem;
use App\Models\Plan;
use App\Models\User;

class QuotaService
{
    public function getActivePlan(User $user): Plan
    {
        $subscription = $user->activeSubscription()->with('plan')->first();

        if ($subscription && $subscription->plan) {
            if ($subscription->current_period_end === null || $subscription->current_period_end->isFuture()) {
                return $subscription->plan;
            }
        }

        return Plan::where('slug', 'free')->firstOrFail();
    }

    public function getUsedBytes(User $user): int
    {
        return (int) DriveItem::withTrashed()
            ->where('owner_id', $user->id)
            ->where('type', DriveItemType::File)
            ->sum('size_bytes');
    }

    public function getTotalQuotaBytes(User $user): int
    {
        $plan = $this->getActivePlan($user);

        return (int) $plan->storage_bytes
            + (int) $user->lifetime_storage_bytes
            + (int) $user->courtesy_storage_bytes;
    }

    public function getAvailableBytes(User $user): int
    {
        return max(0, $this->getTotalQuotaBytes($user) - $this->getUsedBytes($user));
    }

    public function canStore(User $user, int $additionalBytes): bool
    {
        return ($this->getUsedBytes($user) + max(0, $additionalBytes)) <= $this->getTotalQuotaBytes($user);
    }

    public function summary(User $user): array
    {
        $plan = $this->getActivePlan($user);
        $planBytes = (int) $plan->storage_bytes;
        $lifetimeBytes = (int) $user->lifetime_storage_bytes;
        $courtesyBytes = (int) $user->courtesy_storage_bytes;
        $totalBytes = $planBytes + $lifetimeBytes + $courtesyBytes;
        $usedBytes = $this->getUsedBytes($user);
        $percent = $totalBytes > 0 ? round(min(100, ($usedBytes / $totalBytes) * 100), 1) : 100;

        return [
            'plan_slug' => $plan->slug,
            'plan_name_pt' => $plan->name_pt,
            'plan_name_en' => $plan->name_en,
            'plan_bytes' => $planBytes,
            'lifetime_bytes' => $lifetimeBytes,
            'courtesy_bytes' => $courtesyBytes,
            'total_bytes' => $totalBytes,
            'used_bytes' => $usedBytes,
            'available_bytes' => max(0, $totalBytes - $usedBytes),
            'usage_percent' => $percent,
        ];
    }
}
