<?php
/**
 * Central configuration. Every setting comes from an environment variable,
 * optionally loaded from a .env file at the project root (see .env.example).
 * Never commit real credentials.
 */

if (!function_exists('env')) {
    function load_env_file(string $path): void
    {
        if (!is_readable($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            // Real environment variables win over the .env file.
            if (getenv($key) === false) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }

    function env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
    }

    load_env_file(dirname(__DIR__) . '/.env');
}

// Session cookies: HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/lib/csrf.php';

if (!function_exists('app_url')) {
    /**
     * Absolute URL path for a file inside the app, e.g. app_url('html/log_in_page.php').
     * Works whether the app is served from the web root (Docker) or a sub-folder (XAMPP).
     */
    function app_url(string $path = ''): string
    {
        $app_root = str_replace(DIRECTORY_SEPARATOR, '/', (string) realpath(dirname(__DIR__)));
        $doc_root = str_replace(DIRECTORY_SEPARATOR, '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $base = ($doc_root !== '' && str_starts_with($app_root, $doc_root))
            ? substr($app_root, strlen($doc_root))
            : '';
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
