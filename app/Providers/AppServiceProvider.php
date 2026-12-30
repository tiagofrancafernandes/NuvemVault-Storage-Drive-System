<?php

namespace App\Providers;

use App\Enums\SharePermission;
use App\Models\DriveItem;
use App\Models\Team;
use App\Models\User;
use App\Policies\DriveItemPolicy;
use App\Policies\TeamPolicy;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\SimulatedPaymentGateway;
use App\Services\PermissionResolverService;
use App\Services\QuotaService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, SimulatedPaymentGateway::class);
    }

    public function boot(): void
    {
        Gate::policy(DriveItem::class, DriveItemPolicy::class);
        Gate::policy(Team::class, TeamPolicy::class);

        Gate::define('access-admin', fn (User $user): bool => $user->isSuperadmin() && ! $user->isSuspended());

        Gate::define('upload-to-folder', function (User $user, ?DriveItem $folder = null, int $incomingBytes = 0): bool {
            $quotaOwner = $user;

            if ($folder) {
                $resolver = app(PermissionResolverService::class);

                if (! $resolver->allows($user, $folder, SharePermission::Editor)) {
                    return false;
                }
                $quotaOwner = $folder->owner;
            }

            if ($incomingBytes > 0) {
                return app(QuotaService::class)->canStore($quotaOwner, $incomingBytes);
            }

            return true;
        });
    }
}
