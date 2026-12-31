<?php

declare(strict_types=1);

function installer_parse_bytes(string $value): int
{
    $trimmed = trim($value);

    if ($trimmed === '' || $trimmed === '-1') {
        return -1;
    }

    $unit = strtolower(substr($trimmed, -1));
    $number = (int) $trimmed;

    return match ($unit) {
        'g' => $number * 1024 * 1024 * 1024,
        'm' => $number * 1024 * 1024,
        'k' => $number * 1024,
        default => $number,
    };
}

function installer_has_binary(string $binary): bool
{
    if (! function_exists('proc_open')) {
        return false;
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open(['which', $binary], $descriptors, $pipes);

    if (! is_resource($process)) {
        return false;
    }

    fclose($pipes[0]);
    $out = trim((string) stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);

    return $exit === 0 && $out !== '';
}

function installer_is_dir_writable(string $path): bool
{
    if (! is_dir($path) || ! is_writable($path)) {
        return false;
    }

    $probeFile = rtrim($path, '/') . '/.nv_write_probe_' . bin2hex(random_bytes(4));
    $written = file_put_contents($probeFile, 'ok');

    if ($written === false) {
        return false;
    }

    unlink($probeFile);

    return true;
}

function installer_run_checks(string $rootPath): array
{
    $checks = [];

    // 1. PHP Version
    $checks[] = [
        'group' => 'PHP',
        'label' => 'PHP >= 8.2 (current: ' . PHP_VERSION . ')',
        'required' => true,
        'passed' => version_compare(PHP_VERSION, '8.2.0', '>='),
    ];

    // 2. Required Extensions
    $extensions = ['pdo', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'curl', 'bcmath'];

    foreach ($extensions as $ext) {
        $checks[] = [
            'group' => 'Extensions',
            'label' => "ext-{$ext}",
            'required' => true,
            'passed' => extension_loaded($ext),
        ];
    }

    // 3. Database PDO Drivers (at least one required)
    $hasAnyDbDriver = extension_loaded('pdo_sqlite') || extension_loaded('pdo_mysql') || extension_loaded('pdo_pgsql');
    $checks[] = [
        'group' => 'Database Drivers',
        'label' => 'PDO driver (sqlite: ' . (extension_loaded('pdo_sqlite') ? 'yes' : 'no') . ', mysql: ' . (extension_loaded('pdo_mysql') ? 'yes' : 'no') . ', pgsql: ' . (extension_loaded('pdo_pgsql') ? 'yes' : 'no') . ')',
        'required' => true,
        'passed' => $hasAnyDbDriver,
    ];

    // 4. php.ini Upload & Memory Limits
    $fileUploads = filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN);
    $uploadMax = (string) ini_get('upload_max_filesize');
    $postMax = (string) ini_get('post_max_size');
    $memLimit = (string) ini_get('memory_limit');

    $checks[] = [
        'group' => 'php.ini',
        'label' => 'file_uploads = On',
        'required' => true,
        'passed' => $fileUploads,
    ];
    $checks[] = [
        'group' => 'php.ini',
        'label' => "upload_max_filesize >= 8M (current: {$uploadMax})",
        'required' => true,
        'passed' => installer_parse_bytes($uploadMax) >= 8 * 1024 * 1024 || installer_parse_bytes($uploadMax) === -1,
    ];
    $checks[] = [
        'group' => 'php.ini',
        'label' => "post_max_size >= 16M (current: {$postMax})",
        'required' => true,
        'passed' => installer_parse_bytes($postMax) >= 16 * 1024 * 1024 || installer_parse_bytes($postMax) === -1,
    ];
    $checks[] = [
        'group' => 'php.ini',
        'label' => "memory_limit >= 128M (current: {$memLimit})",
        'required' => true,
        'passed' => installer_parse_bytes($memLimit) >= 128 * 1024 * 1024 || installer_parse_bytes($memLimit) === -1,
    ];

    // 5. Writable Directories
    $writablePaths = [
        'storage' => $rootPath . '/storage',
        'storage/app' => $rootPath . '/storage/app',
        'storage/framework' => $rootPath . '/storage/framework',
        'storage/logs' => $rootPath . '/storage/logs',
        'bootstrap/cache' => $rootPath . '/bootstrap/cache',
        'project root (.env)' => $rootPath,
    ];

    foreach ($writablePaths as $label => $fullPath) {
        $checks[] = [
            'group' => 'Permissions',
            'label' => "Writable: {$label}",
            'required' => true,
            'passed' => installer_is_dir_writable($fullPath),
        ];
    }

    // 6. Vendor & Build folders
    $checks[] = [
        'group' => 'Artifacts',
        'label' => 'vendor/autoload.php present',
        'required' => true,
        'passed' => is_file($rootPath . '/vendor/autoload.php'),
    ];
    $checks[] = [
        'group' => 'Artifacts',
        'label' => 'public/build/manifest.json present (optional)',
        'required' => false,
        'passed' => is_file($rootPath . '/public/build/manifest.json'),
    ];

    $allRequiredPassed = true;

    foreach ($checks as $check) {
        if ($check['required'] && ! $check['passed']) {
            $allRequiredPassed = false;

            break;
        }
    }

    return [
        'checks' => $checks,
        'all_required_passed' => $allRequiredPassed,
        'tools' => [
            'proc_open' => function_exists('proc_open'),
            'composer' => installer_has_binary('composer'),
            'npm' => installer_has_binary('npm'),
        ],
    ];
}
