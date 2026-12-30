<?php

namespace App\Services\Payment;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Str;

class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    public function chargeSubscription(User $user, Plan $plan): array
    {
        return [
            'reference' => 'sim_sub_' . Str::lower(Str::random(16)),
            'status' => 'paid',
        ];
    }

    public function chargeLifetimeStorage(User $user, int $amountCents, int $megabytes, string $currency = 'BRL'): array
    {
        return [
            'reference' => 'sim_life_' . Str::lower(Str::random(16)),
            'status' => 'paid',
        ];
    }

    public function cancelSubscription(string $reference): bool
    {
        return true;
    }
}
