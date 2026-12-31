<?php

declare(strict_types=1);

function installer_normalize_locale(?string $raw): ?string
{
    if (! $raw) {
        return null;
    }

    $clean = strtolower(trim(str_replace('_', '-', explode(';', $raw)[0])));

    if ($clean === '') {
        return null;
    }

    if (str_starts_with($clean, 'pt')) {
        return 'pt-BR';
    }

    if (str_starts_with($clean, 'en')) {
        return 'en-US';
    }

    return null;
}

function installer_resolve_locale(): string
{
    if (isset($_GET['lang']) && is_string($_GET['lang'])) {
        $chosen = installer_normalize_locale($_GET['lang']);

        if ($chosen !== null) {
            $_SESSION['installer_locale'] = $chosen;

            return $chosen;
        }
    }

    if (isset($_SESSION['installer_locale']) && is_string($_SESSION['installer_locale'])) {
        $stored = installer_normalize_locale($_SESSION['installer_locale']);

        if ($stored !== null) {
            return $stored;
        }
    }

    $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';

    if (is_string($accept) && $accept !== '') {
        foreach (explode(',', $accept) as $part) {
            $norm = installer_normalize_locale($part);

            if ($norm !== null) {
                return $norm;
            }
        }
    }

    return 'pt-BR';
}

function installer_translations(): array
{
    return [
        'pt-BR' => [
            'title' => 'NuvemVault — Instalador',
            'subtitle' => 'Assistente de instalação independente',
            'locked_title' => 'Aplicação já instalada',
            'locked_body' => 'O arquivo storage/installed.lock existe. Remova-o manualmente caso deseje reinstalar.',
            'step_checks' => '1. Requisitos',
            'step_database' => '2. Banco de Dados',
            'step_storage' => '3. App & Storage',
            'step_admin' => '4. Superadmin',
            'step_finish' => '5. Concluir',
            'checks_heading' => 'Verificação do Servidor',
            'required_ok' => 'Todos os requisitos obrigatórios foram atendidos.',
            'required_fail' => 'Corrija os itens obrigatórios marcados em vermelho antes de instalar.',
            'optional_tools' => 'Ferramentas Opcionais / Manutenção',
            'optional_tools_desc' => 'Seu pacote pode já incluir vendor/ e public/build/. Use os botões abaixo apenas se precisar reinstalar dependências ou recompilar assets.',
            'btn_composer' => 'Instalar dependências Composer',
            'btn_npm' => 'Instalar dependências NPM',
            'btn_build' => 'Compilar assets (npm run build)',
            'btn_next' => 'Continuar',
            'btn_back' => 'Voltar',
            'btn_test_db' => 'Testar conexão',
            'btn_install' => 'Instalar NuvemVault',
            'db_heading' => 'Configuração do Banco de Dados',
            'db_driver' => 'Driver do banco',
            'db_host' => 'Host',
            'db_port' => 'Porta',
            'db_name' => 'Nome do banco',
            'db_user' => 'Usuário',
            'db_pass' => 'Senha',
            'storage_heading' => 'Aplicação & Armazenamento',
            'app_name' => 'Nome da aplicação',
            'app_url' => 'URL da aplicação',
            'app_env' => 'Ambiente',
            'app_locale' => 'Idioma padrão',
            'storage_disk' => 'Disco de armazenamento',
            'admin_heading' => 'Conta Superadmin Inicial',
            'admin_name' => 'Nome completo',
            'admin_email' => 'E-mail',
            'admin_pass' => 'Senha (mín. 8 caracteres)',
            'admin_pass_confirm' => 'Confirmar senha',
            'seed_demo' => 'Semear usuário e arquivos demo (apenas em ambiente local)',
            'finish_heading' => 'Pronto para instalar',
            'finish_desc' => 'Ao clicar abaixo, o instalador irá gravar o .env, executar as migrations, criar os planos, o usuário Superadmin e bloquear este assistente.',
            'installed_title' => 'Instalação concluída!',
            'installed_body' => 'O NuvemVault foi configurado com sucesso e o arquivo storage/installed.lock foi criado.',
            'go_drive' => 'Abrir Meu Drive',
            'go_admin' => 'Abrir Superadmin',
            'security_note' => 'Por segurança, você também pode remover a pasta public/install/ após concluir.',
            'status_ok' => 'OK',
            'status_warn' => 'OPCIONAL',
            'status_fail' => 'FALHOU',
        ],
        'en-US' => [
            'title' => 'NuvemVault — Installer',
            'subtitle' => 'Standalone setup wizard',
            'locked_title' => 'Application already installed',
            'locked_body' => 'The file storage/installed.lock already exists. Remove it manually if you need to re-run setup.',
            'step_checks' => '1. Requirements',
            'step_database' => '2. Database',
            'step_storage' => '3. App & Storage',
            'step_admin' => '4. Superadmin',
            'step_finish' => '5. Finish',
            'checks_heading' => 'Server Requirements Check',
            'required_ok' => 'All required checks passed.',
            'required_fail' => 'Please fix the required items marked in red before continuing.',
            'optional_tools' => 'Optional Tools / Maintenance',
            'optional_tools_desc' => 'Your package may already include vendor/ and public/build/. Use these buttons only if you need to reinstall dependencies or rebuild assets.',
            'btn_composer' => 'Run composer install',
            'btn_npm' => 'Run npm install',
            'btn_build' => 'Run npm run build',
            'btn_next' => 'Continue',
            'btn_back' => 'Back',
            'btn_test_db' => 'Test connection',
            'btn_install' => 'Install NuvemVault',
            'db_heading' => 'Database Configuration',
            'db_driver' => 'Database driver',
            'db_host' => 'Host',
            'db_port' => 'Port',
            'db_name' => 'Database name',
            'db_user' => 'Username',
            'db_pass' => 'Password',
            'storage_heading' => 'Application & Storage',
            'app_name' => 'Application name',
            'app_url' => 'Application URL',
            'app_env' => 'Environment',
            'app_locale' => 'Default locale',
            'storage_disk' => 'Storage disk',
            'admin_heading' => 'Initial Superadmin Account',
            'admin_name' => 'Full name',
            'admin_email' => 'Email',
            'admin_pass' => 'Password (min. 8 chars)',
            'admin_pass_confirm' => 'Confirm password',
            'seed_demo' => 'Seed demo user and sample files (local environment only)',
            'finish_heading' => 'Ready to install',
            'finish_desc' => 'Clicking below will write .env, run migrations, seed plans, create the Superadmin user, and lock this installer.',
            'installed_title' => 'Installation complete!',
            'installed_body' => 'NuvemVault has been configured successfully and storage/installed.lock was created.',
            'go_drive' => 'Open My Drive',
            'go_admin' => 'Open Superadmin',
            'security_note' => 'For extra security, you may also delete public/install/ after setup.',
            'status_ok' => 'OK',
            'status_warn' => 'OPTIONAL',
            'status_fail' => 'FAILED',
        ],
    ];
}

function installer_t(string $key, string $locale): string
{
    $dict = installer_translations();

    return $dict[$locale][$key] ?? $dict['en-US'][$key] ?? $key;
}
