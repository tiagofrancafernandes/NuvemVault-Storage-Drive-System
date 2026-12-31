<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/i18n.php';

require_once __DIR__ . '/checks.php';

require_once __DIR__ . '/env_writer.php';

$rootPath = dirname(__DIR__, 2);
$lockFile = $rootPath . '/storage/installed.lock';
$locale = installer_resolve_locale();
$isLocked = is_file($lockFile);

if (! isset($_SESSION['installer_csrf'])) {
    $_SESSION['installer_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = (string) $_SESSION['installer_csrf'];

// Locked response when already installed (still allow verify_install action)
$requestedAction = $_GET['action'] ?? null;

if ($isLocked && ! isset($_GET['done']) && $requestedAction !== 'verify_install') {
    http_response_code(403);
    ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(installer_t('title', $locale)) ?></title>
    <link rel="stylesheet" href="/install/assets/style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h2><?= htmlspecialchars(installer_t('locked_title', $locale)) ?></h2>
        <p><?= htmlspecialchars(installer_t('locked_body', $locale)) ?></p>
        <div class="actions">
            <a class="btn btn-primary" href="/drive"><?= htmlspecialchars(installer_t('go_drive', $locale)) ?></a>
            <a class="btn btn-secondary" href="/admin"><?= htmlspecialchars(installer_t('go_admin', $locale)) ?></a>
        </div>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

// Helper for JSON responses
function installer_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);

    exit;
}

// Helper to run whitelisted commands safely using proc_open with array args
function installer_exec_array(array $command, string $cwd): array
{
    if (! function_exists('proc_open')) {
        return ['exit_code' => 1, 'output' => 'proc_open is disabled on this server.'];
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, $cwd);

    if (! is_resource($process)) {
        return ['exit_code' => 1, 'output' => 'Failed to start process.'];
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [
        'exit_code' => $exitCode,
        'output' => trim($stdout . "\n" . $stderr),
    ];
}

// AJAX Actions (POST + CSRF required)
$action = $_GET['action'] ?? null;

if ($action !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = (string) file_get_contents('php://input');
    $input = json_decode($rawBody, true);

    if (! is_array($input)) {
        $input = $_POST;
    }

    $sentCsrf = (string) ($input['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (! hash_equals($csrfToken, $sentCsrf)) {
        installer_json(['ok' => false, 'message' => 'Invalid CSRF token.'], 419);
    }

    if ($action === 'fix_permissions') {
        $targets = [
            'storage' => $rootPath . '/storage',
            'storage/app' => $rootPath . '/storage/app',
            'storage/framework' => $rootPath . '/storage/framework',
            'storage/logs' => $rootPath . '/storage/logs',
            'bootstrap/cache' => $rootPath . '/bootstrap/cache',
        ];
        $lines = [];
        $allOk = true;

        foreach ($targets as $label => $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            $chmodOk = is_dir($dir) && chmod($dir, 0775);
            $writable = installer_is_dir_writable($dir);

            if (! $writable) {
                $allOk = false;
            }

            $lines[] = sprintf(
                '%s: chmod=%s, writable=%s',
                $label,
                $chmodOk ? 'ok' : 'fail',
                $writable ? 'yes' : 'no'
            );
        }

        installer_json([
            'ok' => $allOk,
            'output' => implode("\n", $lines),
        ]);
    }

    if ($action === 'run_tool') {
        $tool = (string) ($input['tool'] ?? '');
        $whitelist = [
            'composer_install' => ['composer', 'install', '--no-interaction', '--optimize-autoloader'],
            'npm_install' => ['npm', 'install'],
            'npm_build' => ['npm', 'run', 'build'],
        ];

        if (! isset($whitelist[$tool])) {
            installer_json(['ok' => false, 'message' => 'Tool not allowed.'], 422);
        }

        $result = installer_exec_array($whitelist[$tool], $rootPath);
        installer_json([
            'ok' => $result['exit_code'] === 0,
            'exit_code' => $result['exit_code'],
            'output' => $result['output'],
        ]);
    }

    if ($action === 'test_db') {
        $driver = (string) ($input['db_driver'] ?? 'sqlite');

        try {
            if ($driver === 'sqlite') {
                $dbFile = $rootPath . '/database/database.sqlite';

                if (! is_file($dbFile)) {
                    touch($dbFile);
                }
                new PDO('sqlite:' . $dbFile);
            } elseif ($driver === 'mysql') {
                $host = (string) ($input['db_host'] ?? '127.0.0.1');
                $port = (string) ($input['db_port'] ?? '3306');
                $name = (string) ($input['db_name'] ?? '');
                $user = (string) ($input['db_user'] ?? '');
                $pass = (string) ($input['db_pass'] ?? '');
                $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
                new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            } elseif ($driver === 'pgsql') {
                $host = (string) ($input['db_host'] ?? '127.0.0.1');
                $port = (string) ($input['db_port'] ?? '5432');
                $name = (string) ($input['db_name'] ?? '');
                $user = (string) ($input['db_user'] ?? '');
                $pass = (string) ($input['db_pass'] ?? '');
                $dsn = "pgsql:host={$host};port={$port};dbname={$name}";
                new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            } else {
                installer_json(['ok' => false, 'message' => 'Unsupported database driver.'], 422);
            }

            installer_json(['ok' => true, 'message' => 'Database connection successful!']);
        } catch (Throwable $e) {
            installer_json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    if ($action === 'verify_install') {
        $checks = [];
        $envPath = $rootPath . '/.env';
        $envContent = is_file($envPath) ? (string) file_get_contents($envPath) : '';

        $hasAppKey = preg_match('/^APP_KEY=base64:.+$/m', $envContent) === 1;
        $checks[] = ['label' => '.env present with APP_KEY', 'passed' => is_file($envPath) && $hasAppKey];

        $expectedDriver = (string) ($input['db_driver'] ?? 'sqlite');
        $driverMatch = preg_match('/^DB_CONNECTION=' . preg_quote($expectedDriver, '/') . '$/m', $envContent) === 1;
        $checks[] = ['label' => "DB_CONNECTION={$expectedDriver} persisted", 'passed' => $driverMatch];

        $expectedDisk = (string) ($input['storage_disk'] ?? 'local');
        $diskMatch = preg_match('/^NUVEMVAULT_DISK=' . preg_quote($expectedDisk, '/') . '$/m', $envContent) === 1;
        $checks[] = ['label' => "NUVEMVAULT_DISK={$expectedDisk} persisted", 'passed' => $diskMatch];

        $dbOk = false;
        $migrationsOk = false;
        $adminOk = false;
        $adminEmail = strtolower(trim((string) ($input['admin_email'] ?? '')));

        try {
            if ($expectedDriver === 'sqlite') {
                $pdo = new PDO('sqlite:' . $rootPath . '/database/database.sqlite');
            } elseif ($expectedDriver === 'pgsql') {
                $dsn = 'pgsql:host=' . ($input['db_host'] ?? '127.0.0.1') . ';port=' . ($input['db_port'] ?? '5432') . ';dbname=' . ($input['db_name'] ?? '');
                $pdo = new PDO($dsn, (string) ($input['db_user'] ?? ''), (string) ($input['db_pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            } else {
                $dsn = 'mysql:host=' . ($input['db_host'] ?? '127.0.0.1') . ';port=' . ($input['db_port'] ?? '3306') . ';dbname=' . ($input['db_name'] ?? '') . ';charset=utf8mb4';
                $pdo = new PDO($dsn, (string) ($input['db_user'] ?? ''), (string) ($input['db_pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            }

            $dbOk = true;
            $planCount = (int) $pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn();
            $migrationsOk = $planCount >= 4;

            if ($adminEmail !== '') {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = ?');
                $stmt->execute([$adminEmail]);
                $adminOk = (int) $stmt->fetchColumn() > 0;
            }
        } catch (Throwable) {
            // Reported via check flags below
        }

        $coreOk = is_file($envPath)
            && $hasAppKey
            && $driverMatch
            && $diskMatch
            && $dbOk
            && $migrationsOk
            && $adminOk;

        if ($coreOk && ! is_file($lockFile) && is_dir(dirname($lockFile)) && is_writable(dirname($lockFile))) {
            file_put_contents($lockFile, json_encode([
                'installed_at' => gmdate('c'),
                'app_name' => trim((string) ($input['app_name'] ?? 'NuvemVault')),
                'app_env' => in_array($input['app_env'] ?? 'production', ['local', 'production'], true)
                    ? (string) $input['app_env']
                    : 'production',
            ], JSON_PRETTY_PRINT));
        }

        $checks[] = ['label' => 'Database connection', 'passed' => $dbOk];
        $checks[] = ['label' => 'Migrations & plans seeded', 'passed' => $migrationsOk];
        $checks[] = ['label' => 'Superadmin account created', 'passed' => $adminOk];
        $checks[] = ['label' => 'storage/installed.lock created', 'passed' => is_file($lockFile)];

        $allOk = true;

        foreach ($checks as $chk) {
            if (! $chk['passed']) {
                $allOk = false;

                break;
            }
        }

        installer_json(['ok' => $allOk, 'checks' => $checks]);
    }

    if ($action === 'install') {
        $driver = (string) ($input['db_driver'] ?? 'sqlite');
        $appName = trim((string) ($input['app_name'] ?? 'NuvemVault'));
        $appUrl = trim((string) ($input['app_url'] ?? 'http://localhost'));
        $appEnv = in_array($input['app_env'] ?? 'production', ['local', 'production'], true)
            ? (string) $input['app_env']
            : 'production';
        $appLocale = ($input['app_locale'] ?? 'pt-BR') === 'en-US' ? 'en-US' : 'pt-BR';
        $storageDisk = ($input['storage_disk'] ?? 'local') === 's3' ? 's3' : 'local';

        $adminName = trim((string) ($input['admin_name'] ?? 'Super Admin'));
        $adminEmail = strtolower(trim((string) ($input['admin_email'] ?? '')));
        $adminPass = (string) ($input['admin_pass'] ?? '');
        $seedDemo = ! empty($input['seed_demo']) && $appEnv === 'local';

        if (! filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            installer_json(['ok' => false, 'message' => 'Invalid admin email or password (min 8 chars).'], 422);
        }

        $envUpdates = [
            'APP_NAME' => $appName,
            'APP_ENV' => $appEnv,
            'APP_DEBUG' => $appEnv === 'local' ? 'true' : 'false',
            'APP_URL' => $appUrl,
            'APP_LOCALE' => $appLocale,
            'DB_CONNECTION' => $driver,
            'FILESYSTEM_DISK' => $storageDisk,
            'NUVEMVAULT_DISK' => $storageDisk,
        ];

        if ($driver === 'sqlite') {
            $dbFile = $rootPath . '/database/database.sqlite';

            if (! is_file($dbFile)) {
                touch($dbFile);
            }
            $envUpdates['DB_DATABASE'] = $dbFile;
        } else {
            $envUpdates['DB_HOST'] = (string) ($input['db_host'] ?? '127.0.0.1');
            $envUpdates['DB_PORT'] = (string) ($input['db_port'] ?? ($driver === 'pgsql' ? '5432' : '3306'));
            $envUpdates['DB_DATABASE'] = (string) ($input['db_name'] ?? '');
            $envUpdates['DB_USERNAME'] = (string) ($input['db_user'] ?? '');
            $envUpdates['DB_PASSWORD'] = (string) ($input['db_pass'] ?? '');
        }

        if ($storageDisk === 's3') {
            $envUpdates['AWS_ACCESS_KEY_ID'] = (string) ($input['aws_key'] ?? '');
            $envUpdates['AWS_SECRET_ACCESS_KEY'] = (string) ($input['aws_secret'] ?? '');
            $envUpdates['AWS_DEFAULT_REGION'] = (string) ($input['aws_region'] ?? 'us-east-1');
            $envUpdates['AWS_BUCKET'] = (string) ($input['aws_bucket'] ?? '');
            $envUpdates['AWS_ENDPOINT'] = (string) ($input['aws_endpoint'] ?? '');
            $envUpdates['AWS_USE_PATH_STYLE_ENDPOINT'] = ! empty($input['aws_path_style']) ? 'true' : 'false';
        }

        if (! installer_write_env($rootPath, $envUpdates)) {
            installer_json(['ok' => false, 'message' => 'Failed to write .env file.'], 500);
        }

        // Bootstrap Laravel directly in-process (works on shared hosting without CLI/proc_open)
        try {
            require_once $rootPath . '/vendor/autoload.php';
            $app = require_once $rootPath . '/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();

            Illuminate\Support\Facades\Artisan::call('config:clear');
            Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'PlanSeeder', '--force' => true]);

            $proPlan = App\Models\Plan::where('slug', 'pro')->first();
            $admin = App\Models\User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => $adminName,
                    'password' => Illuminate\Support\Facades\Hash::make($adminPass),
                    'role' => App\Enums\UserRole::Superadmin,
                    'status' => 'active',
                    'is_demo' => false,
                    'locale' => $appLocale,
                    'theme' => 'light',
                    'email_verified_at' => now(),
                ]
            );

            if ($proPlan) {
                App\Models\Subscription::firstOrCreate(
                    ['user_id' => $admin->id, 'status' => 'active'],
                    [
                        'plan_id' => $proPlan->id,
                        'current_period_start' => now(),
                        'current_period_end' => now()->addYear(),
                        'granted_by_admin_id' => $admin->id,
                    ]
                );
            }

            if ($seedDemo) {
                Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'DemoDataSeeder', '--force' => true]);
            }
        } catch (Throwable $e) {
            installer_json(['ok' => false, 'message' => 'Installation error: ' . $e->getMessage()], 500);
        }

        $storageDir = dirname($lockFile);

        if (! is_dir($storageDir) || ! is_writable($storageDir)) {
            installer_json(['ok' => false, 'message' => 'Storage directory is not writable: ' . $storageDir], 500);
        }

        $lockWritten = file_put_contents($lockFile, json_encode([
            'installed_at' => gmdate('c'),
            'app_name' => $appName,
            'app_env' => $appEnv,
        ], JSON_PRETTY_PRINT));

        if ($lockWritten === false) {
            installer_json(['ok' => false, 'message' => 'Failed to create storage/installed.lock.'], 500);
        }

        installer_json(['ok' => true, 'redirect' => '?done=1']);
    }

    installer_json(['ok' => false, 'message' => 'Unknown action.'], 404);
}

$checkReport = installer_run_checks($rootPath);
$isDone = isset($_GET['done']) && $isLocked;
$scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$defaultUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(installer_t('title', $locale)) ?></title>
    <link rel="stylesheet" href="/install/assets/style.css">
</head>
<body>
<div class="container">
    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">NV</div>
            <div>
                <h1><?= htmlspecialchars(installer_t('title', $locale)) ?></h1>
                <p><?= htmlspecialchars(installer_t('subtitle', $locale)) ?></p>
            </div>
        </div>
        <div class="lang-switch">
            <a href="?lang=pt-BR" class="<?= $locale === 'pt-BR' ? 'active' : '' ?>">pt-BR</a>
            <a href="?lang=en-US" class="<?= $locale === 'en-US' ? 'active' : '' ?>">en-US</a>
        </div>
    </header>

    <?php if ($isDone) { ?>
        <div class="card">
            <div class="alert alert-ok"><strong><?= htmlspecialchars(installer_t('installed_title', $locale)) ?></strong></div>
            <p><?= htmlspecialchars(installer_t('installed_body', $locale)) ?></p>
            <p style="color: var(--muted); font-size: 12px;"><?= htmlspecialchars(installer_t('security_note', $locale)) ?></p>
            <div class="actions">
                <a class="btn btn-primary" href="/drive"><?= htmlspecialchars(installer_t('go_drive', $locale)) ?></a>
                <a class="btn btn-secondary" href="/admin"><?= htmlspecialchars(installer_t('go_admin', $locale)) ?></a>
            </div>
        </div>
    <?php } else { ?>
        <nav class="steps">
            <span class="step-pill active" data-pill="1"><?= htmlspecialchars(installer_t('step_checks', $locale)) ?></span>
            <span class="step-pill" data-pill="2"><?= htmlspecialchars(installer_t('step_database', $locale)) ?></span>
            <span class="step-pill" data-pill="3"><?= htmlspecialchars(installer_t('step_storage', $locale)) ?></span>
            <span class="step-pill" data-pill="4"><?= htmlspecialchars(installer_t('step_admin', $locale)) ?></span>
            <span class="step-pill" data-pill="5"><?= htmlspecialchars(installer_t('step_finish', $locale)) ?></span>
        </nav>

        <div id="global-alert" class="alert hidden"></div>

        <!-- Step 1: Checks & Optional Tools -->
        <section class="card" data-step="1">
            <h2><?= htmlspecialchars(installer_t('checks_heading', $locale)) ?></h2>
            <div class="alert <?= $checkReport['all_required_passed'] ? 'alert-ok' : 'alert-error' ?>">
                <?= htmlspecialchars(installer_t($checkReport['all_required_passed'] ? 'required_ok' : 'required_fail', $locale)) ?>
            </div>

            <?php foreach ($checkReport['checks'] as $check) { ?>
                <div class="check-row">
                    <span><?= htmlspecialchars($check['label']) ?></span>
                    <?php if ($check['passed']) { ?>
                        <span class="badge badge-ok"><?= htmlspecialchars(installer_t('status_ok', $locale)) ?></span>
                    <?php } elseif (! $check['required']) { ?>
                        <span class="badge badge-warn"><?= htmlspecialchars(installer_t('status_warn', $locale)) ?></span>
                    <?php } else { ?>
                        <span class="badge badge-fail"><?= htmlspecialchars(installer_t('status_fail', $locale)) ?></span>
                    <?php } ?>
                </div>
            <?php } ?>

            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--surface-low);">
                <strong><?= htmlspecialchars(installer_t('optional_tools', $locale)) ?></strong>
                <p style="margin: 4px 0 0; color: var(--muted); font-size: 11px;"><?= htmlspecialchars(installer_t('optional_tools_desc', $locale)) ?></p>
                <div class="tool-buttons">
                    <button type="button" class="btn btn-secondary" onclick="runTool('composer_install')" <?= ($checkReport['tools']['proc_open'] && $checkReport['tools']['composer']) ? '' : 'disabled' ?>>
                        <?= htmlspecialchars(installer_t('btn_composer', $locale)) ?>
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="runTool('npm_install')" <?= ($checkReport['tools']['proc_open'] && $checkReport['tools']['npm']) ? '' : 'disabled' ?>>
                        <?= htmlspecialchars(installer_t('btn_npm', $locale)) ?>
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="runTool('npm_build')" <?= ($checkReport['tools']['proc_open'] && $checkReport['tools']['npm']) ? '' : 'disabled' ?>>
                        <?= htmlspecialchars(installer_t('btn_build', $locale)) ?>
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="fixPermissions()">
                        <?= htmlspecialchars($locale === 'en-US' ? 'Fix storage permissions (0775)' : 'Corrigir permissões (storage 0775)') ?>
                    </button>
                </div>
                <pre id="tool-output" class="output hidden"></pre>
            </div>

            <div class="actions">
                <span></span>
                <button type="button" class="btn btn-primary" onclick="goStep(2)" <?= $checkReport['all_required_passed'] ? '' : 'disabled' ?>>
                    <?= htmlspecialchars(installer_t('btn_next', $locale)) ?>
                </button>
            </div>
        </section>

        <form id="install-form">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">

            <!-- Step 2: Database -->
            <section class="card hidden" data-step="2">
                <h2><?= htmlspecialchars(installer_t('db_heading', $locale)) ?></h2>
                <div class="field">
                    <label><?= htmlspecialchars(installer_t('db_driver', $locale)) ?></label>
                    <select name="db_driver" id="db_driver" onchange="toggleDbFields()">
                        <option value="sqlite">SQLite</option>
                        <option value="mysql">MySQL / MariaDB</option>
                        <option value="pgsql">PostgreSQL</option>
                    </select>
                </div>
                <div id="db-remote-fields" class="hidden">
                    <div class="grid-2">
                        <div class="field"><label><?= htmlspecialchars(installer_t('db_host', $locale)) ?></label><input name="db_host" value="127.0.0.1"></div>
                        <div class="field"><label><?= htmlspecialchars(installer_t('db_port', $locale)) ?></label><input name="db_port" id="db_port" value="3306"></div>
                    </div>
                    <div class="grid-2">
                        <div class="field"><label><?= htmlspecialchars(installer_t('db_name', $locale)) ?></label><input name="db_name" value="nuvemvault"></div>
                        <div class="field"><label><?= htmlspecialchars(installer_t('db_user', $locale)) ?></label><input name="db_user" value="root"></div>
                    </div>
                    <div class="field">
                        <label><?= htmlspecialchars(installer_t('db_pass', $locale)) ?></label>
                        <div class="pw-wrap">
                            <input type="password" name="db_pass" id="db_pass">
                            <button type="button" class="pw-toggle" onclick="togglePassword('db_pass', this)">Ver</button>
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-secondary" onclick="goStep(1)"><?= htmlspecialchars(installer_t('btn_back', $locale)) ?></button>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="btn btn-secondary" onclick="testDb()"><?= htmlspecialchars(installer_t('btn_test_db', $locale)) ?></button>
                        <button type="button" class="btn btn-primary" onclick="goStep(3)"><?= htmlspecialchars(installer_t('btn_next', $locale)) ?></button>
                    </div>
                </div>
            </section>

            <!-- Step 3: App & Storage -->
            <section class="card hidden" data-step="3">
                <h2><?= htmlspecialchars(installer_t('storage_heading', $locale)) ?></h2>
                <div class="grid-2">
                    <div class="field"><label><?= htmlspecialchars(installer_t('app_name', $locale)) ?></label><input name="app_name" value="NuvemVault"></div>
                    <div class="field"><label><?= htmlspecialchars(installer_t('app_url', $locale)) ?></label><input name="app_url" value="<?= htmlspecialchars($defaultUrl) ?>"></div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label><?= htmlspecialchars(installer_t('app_env', $locale)) ?></label>
                        <select name="app_env" id="app_env">
                            <option value="production">production</option>
                            <option value="local">local</option>
                        </select>
                    </div>
                    <div class="field">
                        <label><?= htmlspecialchars(installer_t('app_locale', $locale)) ?></label>
                        <select name="app_locale">
                            <option value="pt-BR" <?= $locale === 'pt-BR' ? 'selected' : '' ?>>pt-BR</option>
                            <option value="en-US" <?= $locale === 'en-US' ? 'selected' : '' ?>>en-US</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label><?= htmlspecialchars(installer_t('storage_disk', $locale)) ?></label>
                    <select name="storage_disk" id="storage_disk" onchange="toggleS3Fields()">
                        <option value="local">Local (storage/app/private)</option>
                        <option value="s3">S3 / R2 / MinIO (S3-compatible)</option>
                    </select>
                </div>
                <div id="s3-fields" class="hidden">
                    <div class="grid-2">
                        <div class="field"><label>AWS_ACCESS_KEY_ID</label><input name="aws_key"></div>
                        <div class="field">
                            <label>AWS_SECRET_ACCESS_KEY</label>
                            <div class="pw-wrap">
                                <input type="password" name="aws_secret" id="aws_secret">
                                <button type="button" class="pw-toggle" onclick="togglePassword('aws_secret', this)">Ver</button>
                            </div>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="field"><label>AWS_DEFAULT_REGION</label><input name="aws_region" value="us-east-1"></div>
                        <div class="field"><label>AWS_BUCKET</label><input name="aws_bucket"></div>
                    </div>
                    <div class="field"><label>AWS_ENDPOINT (optional)</label><input name="aws_endpoint" placeholder="https://..."></div>
                    <label style="font-size:12px;"><input type="checkbox" name="aws_path_style" value="1"> AWS_USE_PATH_STYLE_ENDPOINT</label>
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-secondary" onclick="goStep(2)"><?= htmlspecialchars(installer_t('btn_back', $locale)) ?></button>
                    <button type="button" class="btn btn-primary" onclick="goStep(4)"><?= htmlspecialchars(installer_t('btn_next', $locale)) ?></button>
                </div>
            </section>

            <!-- Step 4: Superadmin -->
            <section class="card hidden" data-step="4">
                <h2><?= htmlspecialchars(installer_t('admin_heading', $locale)) ?></h2>
                <div class="field"><label><?= htmlspecialchars(installer_t('admin_name', $locale)) ?></label><input name="admin_name" value="Super Admin" required></div>
                <div class="field"><label><?= htmlspecialchars(installer_t('admin_email', $locale)) ?></label><input type="email" name="admin_email" value="admin@mail.com" required></div>
                <div class="grid-2">
                    <div class="field">
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            <span><?= htmlspecialchars(installer_t('admin_pass', $locale)) ?></span>
                            <button type="button" class="pw-toggle" style="position:static; padding:1px 6px;" onclick="generateAdminPassword()">Gerar senha forte</button>
                        </label>
                        <div class="pw-wrap">
                            <input type="password" name="admin_pass" id="admin_pass" minlength="8" required oninput="updatePasswordStrength(this.value)">
                            <button type="button" class="pw-toggle" onclick="togglePassword('admin_pass', this)">Ver</button>
                        </div>
                        <div class="pw-meter">
                            <div class="pw-bar"><div id="pw-bar-fill" class="pw-bar-fill"></div></div>
                            <div class="pw-meta">
                                <span id="pw-level">—</span>
                                <span id="pw-score">0/100</span>
                            </div>
                        </div>
                    </div>
                    <div class="field">
                        <label><?= htmlspecialchars(installer_t('admin_pass_confirm', $locale)) ?></label>
                        <div class="pw-wrap">
                            <input type="password" name="admin_pass_confirm" id="admin_pass_confirm" minlength="8" required>
                            <button type="button" class="pw-toggle" onclick="togglePassword('admin_pass_confirm', this)">Ver</button>
                        </div>
                    </div>
                </div>
                <label style="font-size:12px;"><input type="checkbox" name="seed_demo" value="1"> <?= htmlspecialchars(installer_t('seed_demo', $locale)) ?></label>
                <div class="actions">
                    <button type="button" class="btn btn-secondary" onclick="goStep(3)"><?= htmlspecialchars(installer_t('btn_back', $locale)) ?></button>
                    <button type="button" class="btn btn-primary" onclick="goStep(5)"><?= htmlspecialchars(installer_t('btn_next', $locale)) ?></button>
                </div>
            </section>

            <!-- Step 5: Finish -->
            <section class="card hidden" data-step="5">
                <h2><?= htmlspecialchars(installer_t('finish_heading', $locale)) ?></h2>
                <p style="color: var(--muted);"><?= htmlspecialchars(installer_t('finish_desc', $locale)) ?></p>
                <div id="verify-results" class="hidden" style="margin-top: 12px;"></div>
                <div class="actions">
                    <button type="button" class="btn btn-secondary" onclick="goStep(4)"><?= htmlspecialchars(installer_t('btn_back', $locale)) ?></button>
                    <button type="button" class="btn btn-primary" id="btn-install" onclick="submitInstall()"><?= htmlspecialchars(installer_t('btn_install', $locale)) ?></button>
                </div>
            </section>
        </form>
    <?php } ?>
</div>

<script>
const CSRF = <?= json_encode($csrfToken) ?>;

function showAlert(msg, ok = true) {
    const el = document.getElementById('global-alert');
    el.textContent = msg;
    el.className = 'alert ' + (ok ? 'alert-ok' : 'alert-error');
}

function goStep(step) {
    document.querySelectorAll('[data-step]').forEach((el) => {
        el.classList.toggle('hidden', Number(el.dataset.step) !== step);
    });
    document.querySelectorAll('[data-pill]').forEach((el) => {
        el.classList.toggle('active', Number(el.dataset.pill) === step);
    });
    document.getElementById('global-alert')?.classList.add('hidden');
}

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.textContent = isHidden ? 'Ocultar' : 'Ver';
}

function updatePasswordStrength(pw) {
    let score = 0;
    if (pw.length >= 8) score += 25;
    if (pw.length >= 12) score += 15;
    if (/[a-z]/.test(pw)) score += 10;
    if (/[A-Z]/.test(pw)) score += 15;
    if (/[0-9]/.test(pw)) score += 15;
    if (/[^A-Za-z0-9]/.test(pw)) score += 20;
    score = Math.min(100, score);

    const fill = document.getElementById('pw-bar-fill');
    const level = document.getElementById('pw-level');
    const scoreEl = document.getElementById('pw-score');
    if (!fill || !level || !scoreEl) return;

    let color = '#ba1a1a';
    let label = 'Insegura';
    if (score >= 80) { color = '#006c4a'; label = 'Forte'; }
    else if (score >= 60) { color = '#1d4ed8'; label = 'Boa'; }
    else if (score >= 40) { color = '#b45309'; label = 'Razoável'; }

    fill.style.width = score + '%';
    fill.style.backgroundColor = color;
    level.textContent = pw.length ? label : '—';
    level.style.color = pw.length ? color : 'var(--muted)';
    scoreEl.textContent = score + '/100';
}

function generateAdminPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*-_';
    const arr = new Uint32Array(18);
    crypto.getRandomValues(arr);
    let pw = '';
    for (let i = 0; i < arr.length; i++) {
        pw += chars[arr[i] % chars.length];
    }
    const p1 = document.getElementById('admin_pass');
    const p2 = document.getElementById('admin_pass_confirm');
    p1.value = pw;
    p2.value = pw;
    p1.type = 'text';
    p2.type = 'text';
    updatePasswordStrength(pw);
}

function toggleDbFields() {
    const driver = document.getElementById('db_driver').value;
    document.getElementById('db-remote-fields').classList.toggle('hidden', driver === 'sqlite');
    if (driver === 'pgsql') document.getElementById('db_port').value = '5432';
    if (driver === 'mysql') document.getElementById('db_port').value = '3306';
}

function toggleS3Fields() {
    const disk = document.getElementById('storage_disk').value;
    document.getElementById('s3-fields').classList.toggle('hidden', disk !== 's3');
}

async function fixPermissions() {
    const out = document.getElementById('tool-output');
    out.classList.remove('hidden');
    out.textContent = 'Updating permissions...';
    const res = await fetch('?action=fix_permissions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ _csrf: CSRF }),
    });
    const data = await res.json();
    out.textContent = data.output || (data.ok ? 'Done.' : 'Failed.');
    showAlert(
        data.ok ? 'Storage permissions updated and verified writable.' : 'Some directories are still not writable.',
        Boolean(data.ok)
    );
}

async function runTool(tool) {
    const out = document.getElementById('tool-output');
    out.classList.remove('hidden');
    out.textContent = 'Running ' + tool + '...';
    const res = await fetch('?action=run_tool', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ _csrf: CSRF, tool }),
    });
    const data = await res.json();
    out.textContent = data.output || data.message || 'Done.';
    showAlert(data.ok ? 'Command completed successfully.' : 'Command failed.', data.ok);
}

async function testDb() {
    const form = new FormData(document.getElementById('install-form'));
    const payload = Object.fromEntries(form.entries());
    const res = await fetch('?action=test_db', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    showAlert(data.message, data.ok);
}

function renderVerifyChecks(checks) {
    const box = document.getElementById('verify-results');
    if (!box) return;
    box.classList.remove('hidden');
    box.innerHTML = checks.map((c) => (
        `<div class="check-row"><span>${c.label}</span><span class="badge ${c.passed ? 'badge-ok' : 'badge-fail'}">${c.passed ? 'OK' : 'FAIL'}</span></div>`
    )).join('');
}

async function waitMs(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

async function submitInstall() {
    const form = new FormData(document.getElementById('install-form'));
    const payload = Object.fromEntries(form.entries());
    if (payload.admin_pass !== payload.admin_pass_confirm) {
        showAlert('Passwords do not match.', false);
        return;
    }

    const btn = document.getElementById('btn-install');
    btn.disabled = true;
    showAlert('Instalando e aguardando recarregamento do servidor...', true);

    try {
        try {
            const res = await fetch('?action=install', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok && !data.ok) {
                showAlert(data.message || 'Installation failed.', false);
                return;
            }
        } catch (_networkRestartErr) {
            // php artisan serve may restart briefly after updating .env
        }

        // Wait briefly for server reload, then verify persisted config/DB/migrations
        let verified = false;
        for (let attempt = 1; attempt <= 3; attempt++) {
            await waitMs(1500);
            try {
                const vRes = await fetch('?action=verify_install', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const vData = await vRes.json();
                renderVerifyChecks(vData.checks || []);
                if (vData.ok) {
                    verified = true;
                    showAlert('Instalação verificada com sucesso! Redirecionando...', true);
                    await waitMs(800);
                    window.location.href = '?done=1';
                    return;
                }
            } catch (_retryErr) {
                // Retry on transient restart
            }
        }

        if (!verified) {
            showAlert('Instalação executada, mas algumas verificações falharam. Revise a lista abaixo.', false);
        }
    } finally {
        btn.disabled = false;
    }
}
</script>
</body>
</html>
