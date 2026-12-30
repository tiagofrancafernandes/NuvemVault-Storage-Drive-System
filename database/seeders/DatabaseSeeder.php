<?php

namespace Database\Seeders;

use App\Enums\AbuseCategory;
use App\Enums\AbuseStatus;
use App\Enums\DriveItemType;
use App\Enums\UserRole;
use App\Enums\VirusStatus;
use App\Models\AbuseReport;
use App\Models\DriveItem;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
        ]);

        $freePlan = Plan::where('slug', 'free')->firstOrFail();
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        // Superadmin account
        $admin = User::updateOrCreate(
            ['email' => 'admin@nuvemvault.local'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Superadmin,
                'status' => 'active',
                'locale' => 'pt-BR',
                'theme' => 'light',
                'email_verified_at' => now(),
                'courtesy_storage_bytes' => 10 * (1024 ** 3),
            ]
        );

        Subscription::firstOrCreate(
            ['user_id' => $admin->id, 'status' => 'active'],
            [
                'plan_id' => $proPlan->id,
                'current_period_start' => now(),
                'current_period_end' => now()->addYear(),
                'granted_by_admin_id' => $admin->id,
            ]
        );

        // Demo user account
        $demo = User::updateOrCreate(
            ['email' => 'demo@nuvemvault.local'],
            [
                'name' => 'Marina Souza',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'status' => 'active',
                'locale' => 'pt-BR',
                'theme' => 'light',
                'email_verified_at' => now(),
                'lifetime_storage_bytes' => 15 * (1024 ** 3),
            ]
        );

        Subscription::firstOrCreate(
            ['user_id' => $demo->id, 'status' => 'active'],
            [
                'plan_id' => $proPlan->id,
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]
        );

        // Secondary collaborator account
        $collab = User::updateOrCreate(
            ['email' => 'carlos@nuvemvault.local'],
            [
                'name' => 'Carlos Lima',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'status' => 'active',
                'locale' => 'en-US',
                'theme' => 'light',
                'email_verified_at' => now(),
            ]
        );

        Subscription::firstOrCreate(
            ['user_id' => $collab->id, 'status' => 'active'],
            [
                'plan_id' => $freePlan->id,
                'current_period_start' => now(),
                'current_period_end' => null,
            ]
        );

        // Sample pinned folders for demo user
        if ($demo->driveItems()->count() === 0) {
            $contracts = DriveItem::create([
                'owner_id' => $demo->id,
                'type' => DriveItemType::Folder,
                'name' => 'Contratos & Jurídico',
                'icon' => 'mdi:gavel',
                'color' => '#0037B0',
                'is_pinned' => true,
                'pinned_at' => now()->subDays(3),
                'virus_status' => VirusStatus::Clean,
            ]);

            $marketing = DriveItem::create([
                'owner_id' => $demo->id,
                'type' => DriveItemType::Folder,
                'name' => 'Campanhas 2026',
                'icon' => 'mdi:bullhorn',
                'color' => '#006C4A',
                'is_pinned' => true,
                'pinned_at' => now()->subDays(2),
                'virus_status' => VirusStatus::Clean,
            ]);

            $finance = DriveItem::create([
                'owner_id' => $demo->id,
                'type' => DriveItemType::Folder,
                'name' => 'Financeiro',
                'icon' => 'mdi:bank',
                'color' => '#7F2500',
                'is_pinned' => true,
                'pinned_at' => now()->subDay(),
                'virus_status' => VirusStatus::Clean,
            ]);

            DriveItem::create([
                'owner_id' => $demo->id,
                'parent_id' => $contracts->id,
                'type' => DriveItemType::Folder,
                'name' => 'Clientes Enterprise',
                'icon' => 'mdi:briefcase',
                'color' => '#1D4ED8',
                'virus_status' => VirusStatus::Clean,
            ]);

            // Sample Team
            $team = Team::create([
                'owner_id' => $demo->id,
                'name' => 'Design & Produto',
                'description' => 'Equipe colaborativa para revisão de documentos e apresentações.',
            ]);
            $team->members()->attach($collab->id, [
                'role' => 'member',
                'added_by_id' => $demo->id,
            ]);

            // Sample symlink inside Marketing pointing to Finance folder
            DriveItem::create([
                'owner_id' => $demo->id,
                'parent_id' => $marketing->id,
                'type' => DriveItemType::Symlink,
                'target_item_id' => $finance->id,
                'name' => 'Atalho — Financeiro',
                'icon' => 'mdi:link-variant',
                'color' => '#006C4A',
                'virus_status' => VirusStatus::Clean,
            ]);

            // Sample abuse report for Superadmin view
            AbuseReport::create([
                'reporter_name' => 'João Mendes',
                'reporter_email' => 'joao@editora.example',
                'category' => AbuseCategory::Copyright,
                'description' => 'Relato demonstrativo de verificação de direitos autorais para o painel Superadmin.',
                'evidence_url' => 'https://example.com/dmca-notice',
                'status' => AbuseStatus::Open,
            ]);
        }
    }
}
