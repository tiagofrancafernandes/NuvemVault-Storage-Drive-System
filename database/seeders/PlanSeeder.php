<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $gb = 1024 ** 3;

        $plans = [
            [
                'slug' => 'free',
                'name_pt' => 'Gratuito',
                'name_en' => 'Free',
                'description_pt' => 'Para começar a organizar e visualizar seus documentos com segurança.',
                'description_en' => 'Start organizing and previewing your documents securely.',
                'storage_bytes' => 5 * $gb,
                'monthly_price_cents' => 0,
                'currency' => 'BRL',
                'max_teams' => 1,
                'max_team_members' => 3,
                'features_pt' => [
                    '5 GB inclusos na criação da conta',
                    'Preview DOCX, XLSX, PPTX, PDF, imagem e vídeo',
                    'Links públicos com controle de permissão',
                    '1 Team (até 3 membros)',
                    'Lixeira com retenção de 30 dias',
                ],
                'features_en' => [
                    '5 GB included on account creation',
                    'Preview DOCX, XLSX, PPTX, PDF, image & video',
                    'Public links with permission controls',
                    '1 Team (up to 3 members)',
                    '30-day trash retention',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'starter',
                'name_pt' => 'Starter',
                'name_en' => 'Starter',
                'description_pt' => 'Ideal para freelancers e pequenos projetos compartilhados.',
                'description_en' => 'Ideal for freelancers and small shared projects.',
                'storage_bytes' => 100 * $gb,
                'monthly_price_cents' => 1900,
                'currency' => 'BRL',
                'max_teams' => 5,
                'max_team_members' => 10,
                'features_pt' => [
                    '100 GB de armazenamento em nuvem',
                    'Até 5 Teams estilo GitHub',
                    'Links simbólicos entre pastas',
                    'Pastas customizadas com ícone e cor',
                    'Compartilhamento por e-mail e link público',
                ],
                'features_en' => [
                    '100 GB cloud storage',
                    'Up to 5 GitHub-style Teams',
                    'Cross-folder symbolic links',
                    'Custom folder icons & colors',
                    'Email & public link sharing',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'pro',
                'name_pt' => 'Pro',
                'name_en' => 'Pro',
                'description_pt' => 'Para profissionais e equipes que precisam de espaço e colaboração contínua.',
                'description_en' => 'For professionals and teams needing serious space and collaboration.',
                'storage_bytes' => 500 * $gb,
                'monthly_price_cents' => 4900,
                'currency' => 'BRL',
                'max_teams' => null,
                'max_team_members' => null,
                'features_pt' => [
                    '500 GB de armazenamento rápido',
                    'Teams e membros ilimitados',
                    'Pastas fixadas e comentários colaborativos',
                    'Streaming de vídeo com Range Requests',
                    'Compatível com espaço vitalício acumulável',
                ],
                'features_en' => [
                    '500 GB high-speed storage',
                    'Unlimited Teams & members',
                    'Pinned folders & collaborative comments',
                    'Video streaming with Range Requests',
                    'Stackable lifetime storage support',
                ],
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'business',
                'name_pt' => 'Business',
                'name_en' => 'Business',
                'description_pt' => 'Escalabilidade, auditoria e segurança máxima para operações críticas.',
                'description_en' => 'Scalability, auditing, and maximum security for critical operations.',
                'storage_bytes' => 2048 * $gb,
                'monthly_price_cents' => 12900,
                'currency' => 'BRL',
                'max_teams' => null,
                'max_team_members' => null,
                'features_pt' => [
                    '2 TB de armazenamento dedicado',
                    'Tudo do plano Pro sem limites',
                    'Verificação antivírus ClamAV prioritária',
                    'Auditoria de compartilhamentos e denúncias',
                    'SLA 99,9% e suporte prioritário',
                ],
                'features_en' => [
                    '2 TB dedicated storage',
                    'Everything in Pro without limits',
                    'Priority ClamAV virus scanning',
                    'Sharing & abuse report auditing',
                    '99.9% SLA and priority support',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
