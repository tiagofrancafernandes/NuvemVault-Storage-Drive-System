<?php

declare(strict_types=1);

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
use App\Services\FileStorageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    protected const BYTES_PER_GB = 1024 ** 3;
    protected const DEMO_LIFETIME_GB = 15;

    public function run(FileStorageService $storage): void
    {
        $demoEmail = (string) config('nuvemvault.demo.email', 'demo@mail.com');
        $demoPassword = (string) config('nuvemvault.demo.password', 'password');
        $proPlan = Plan::where('slug', 'pro')->firstOrFail();

        $demoUser = User::updateOrCreate(
            ['email' => $demoEmail],
            [
                'name' => 'Demo User',
                'password' => Hash::make($demoPassword),
                'role' => UserRole::User,
                'status' => 'active',
                'is_demo' => true,
                'locale' => 'pt-BR',
                'theme' => 'light',
                'email_verified_at' => now(),
                'lifetime_storage_bytes' => static::DEMO_LIFETIME_GB * static::BYTES_PER_GB,
            ]
        );

        $this->resetDemoAccountData($demoUser, $storage);

        $demoUser->subscriptions()->where('status', 'active')->update([
            'status' => 'canceled',
            'canceled_at' => now(),
        ]);

        Subscription::create([
            'user_id' => $demoUser->id,
            'plan_id' => $proPlan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->seedDemoWorkspace($demoUser);
    }

    protected function resetDemoAccountData(User $demoUser, FileStorageService $storage): void
    {
        $allItems = DriveItem::withTrashed()
            ->where('owner_id', $demoUser->id)
            ->get();

        foreach ($allItems as $item) {
            $storage->deletePhysicalFile($item);
        }

        // Remove symlinks first to satisfy FK constraints cleanly
        DriveItem::withTrashed()
            ->where('owner_id', $demoUser->id)
            ->where('type', DriveItemType::Symlink)
            ->forceDelete();

        DriveItem::withTrashed()
            ->where('owner_id', $demoUser->id)
            ->forceDelete();

        Team::where('owner_id', $demoUser->id)->delete();

        AbuseReport::where('reporter_email', 'demo-report@example.test')->delete();
    }

    protected function seedDemoWorkspace(User $demoUser): void
    {
        $contracts = DriveItem::create([
            'owner_id' => $demoUser->id,
            'type' => DriveItemType::Folder,
            'name' => 'Contratos & Jurídico',
            'icon' => 'mdi:gavel',
            'color' => '#0037B0',
            'is_pinned' => true,
            'pinned_at' => now()->subDays(3),
            'virus_status' => VirusStatus::Clean,
        ]);

        $marketing = DriveItem::create([
            'owner_id' => $demoUser->id,
            'type' => DriveItemType::Folder,
            'name' => 'Campanhas 2026',
            'icon' => 'mdi:bullhorn',
            'color' => '#006C4A',
            'is_pinned' => true,
            'pinned_at' => now()->subDays(2),
            'virus_status' => VirusStatus::Clean,
        ]);

        $finance = DriveItem::create([
            'owner_id' => $demoUser->id,
            'type' => DriveItemType::Folder,
            'name' => 'Financeiro',
            'icon' => 'mdi:bank',
            'color' => '#7F2500',
            'is_pinned' => true,
            'pinned_at' => now()->subDay(),
            'virus_status' => VirusStatus::Clean,
        ]);

        DriveItem::create([
            'owner_id' => $demoUser->id,
            'parent_id' => $contracts->id,
            'type' => DriveItemType::Folder,
            'name' => 'Clientes Enterprise',
            'icon' => 'mdi:briefcase',
            'color' => '#1D4ED8',
            'virus_status' => VirusStatus::Clean,
        ]);

        DriveItem::create([
            'owner_id' => $demoUser->id,
            'parent_id' => $marketing->id,
            'type' => DriveItemType::Symlink,
            'target_item_id' => $finance->id,
            'name' => 'Atalho — Financeiro',
            'icon' => 'mdi:link-variant',
            'color' => '#006C4A',
            'virus_status' => VirusStatus::Clean,
        ]);

        $this->storeDemoFile(
            $demoUser,
            $finance,
            'resumo-financeiro-2026.csv',
            'text/csv',
            'csv',
            "Mes,Receita,Despesas,Resultado\nJaneiro,45000,18000,27000\nFevereiro,52000,19500,32500\nMarco,61000,21000,40000\n"
        );

        $this->storeDemoFile(
            $demoUser,
            null,
            'notas-reuniao.txt',
            'text/plain',
            'txt',
            "NuvemVault Demo Workspace\n\nEste ambiente demo e restaurado automaticamente pelo DemoDataSeeder.\n"
        );

        $this->storeDemoFile(
            $demoUser,
            $contracts,
            'guia-boas-vindas.pdf',
            'application/pdf',
            'pdf',
            $this->minimalValidPdf('NuvemVault Demo Guide')
        );

        $this->storeDemoFile(
            $demoUser,
            $marketing,
            'banner-nuvemvault.png',
            'image/png',
            'png',
            $this->minimalValidPng()
        );

        Team::create([
            'owner_id' => $demoUser->id,
            'name' => 'Design & Produto',
            'description' => 'Equipe colaborativa demonstrativa para revisão de documentos.',
        ]);

        AbuseReport::create([
            'reporter_name' => 'Demo Reporter',
            'reporter_email' => 'demo-report@example.test',
            'category' => AbuseCategory::Copyright,
            'description' => 'Relato demonstrativo de verificação de direitos autorais para o painel Superadmin.',
            'evidence_url' => 'https://example.com/dmca-notice',
            'status' => AbuseStatus::Open,
        ]);
    }

    protected function storeDemoFile(
        User $owner,
        ?DriveItem $parent,
        string $name,
        string $mimeType,
        string $extension,
        string $content
    ): DriveItem {
        $disk = (string) config('nuvemvault.storage_disk', 'local');
        $uuid = (string) Str::uuid();
        $path = "drive/{$owner->id}/demo/{$uuid}.{$extension}";

        Storage::disk($disk)->put($path, $content);

        return DriveItem::create([
            'uuid' => $uuid,
            'owner_id' => $owner->id,
            'parent_id' => $parent?->id,
            'type' => DriveItemType::File,
            'name' => $name,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => strlen($content),
            'storage_disk' => $disk,
            'storage_path' => $path,
            'sha256_hash' => hash('sha256', $content),
            'virus_status' => VirusStatus::Clean,
        ]);
    }

    protected function minimalValidPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 18 Tf 50 720 Td ({$escaped}) Tj ET";
        $streamLength = strlen($stream);

        return "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$streamLength} >> stream\n{$stream}\nendstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            . "trailer << /Root 1 0 R >>\n%%EOF\n";
    }

    protected function minimalValidPng(): string
    {
        // 1x1 Nordic Cobalt (#0037B0) PNG pixel
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYGBoAAIAAQAB/x0pWQAAAABJRU5ErkJggg=='
        );
    }
}
