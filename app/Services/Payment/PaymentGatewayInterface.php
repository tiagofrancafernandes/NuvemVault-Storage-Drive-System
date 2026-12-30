<?php

namespace App\Services\Payment;

use App\Models\Plan;
use App\Models\User;

interface PaymentGatewayInterface
{
    /**
     * @return array{reference: string, status: string}
     */
    public function chargeSubscription(User $user, Plan $plan): array;

    /**
     * @return array{reference: string, status: string}
     */
    public function chargeLifetimeStorage(User $user, int $amountCents, int $megabytes, string $currency = 'BRL'): array;

    public function cancelSubscription(string $reference): bool;
}
