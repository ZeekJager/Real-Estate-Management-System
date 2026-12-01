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
