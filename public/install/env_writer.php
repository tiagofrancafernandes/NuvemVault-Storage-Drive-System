<?php

declare(strict_types=1);

function installer_escape_env_value(string $value): string
{
    if ($value === '') {
        return '';
    }

    if (preg_match('/[\s#"\'\\\\]/', $value) === 1) {
        $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);

        return "\"{$escaped}\"";
    }

    return $value;
}

/**
 * Write or update key/value pairs in .env while preserving unrelated lines.
 *
 * @param  array<string, string>  $updates
 */
function installer_write_env(string $rootPath, array $updates): bool
{
    $envPath = $rootPath . '/.env';
    $examplePath = $rootPath . '/.env.example';

    if (is_file($envPath)) {
        $content = (string) file_get_contents($envPath);
    } elseif (is_file($examplePath)) {
        $content = (string) file_get_contents($examplePath);
    } else {
        $content = '';
    }

    if (! isset($updates['APP_KEY']) || $updates['APP_KEY'] === '') {
        if (preg_match('/^APP_KEY=base64:.+$/m', $content) !== 1) {
            $updates['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
        }
    }

    foreach ($updates as $key => $rawValue) {
        $formatted = installer_escape_env_value($rawValue);
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $content) === 1) {
            $content = (string) preg_replace($pattern, "{$key}={$formatted}", $content);
        } else {
            $content = rtrim($content) . "\n{$key}={$formatted}\n";
        }
    }

    return file_put_contents($envPath, $content) !== false;
}
