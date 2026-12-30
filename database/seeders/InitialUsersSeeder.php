<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialUsersSeeder extends Seeder
{
    public function run(): void
    {
        $proPlan = Plan::where('slug', 'pro')->first();

        $admin = User::updateOrCreate(
            ['email' => 'admin@mail.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('power@123'),
                'role' => UserRole::Superadmin,
                'status' => 'active',
                'is_demo' => false,
                'locale' => 'pt-BR',
                'theme' => 'light',
                'email_verified_at' => now(),
                'courtesy_storage_bytes' => 10 * (1024 ** 3),
            ]
        );

        if (! $proPlan) {
            return;
        }

        Subscription::firstOrCreate(
            ['user_id' => $admin->id, 'status' => 'active'],
            [
                'plan_id' => $proPlan->id,
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
                'granted_by_admin_id' => $admin->id,
            ]
        );
    }
}
