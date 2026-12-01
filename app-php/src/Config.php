<?php

declare(strict_types=1);

namespace App;

final class Config
{
    private static ?array $env = null;

    public static function load(?string $envPath = null): void
    {
        if (self::$env !== null) {
            return;
        }
        $path = $envPath ?? dirname(__DIR__, 2) . '/.env';
        self::$env = [];
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $trimmed, 2);
            self::$env[trim($key)] = trim($val);
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        self::load();
        return self::$env[$key] ?? ($_ENV[$key] ?? $default);
    }

    public static function dbHost(): string { return self::get('DB_HOST', '127.0.0.1'); }
    public static function dbPort(): int { return (int) self::get('DB_PORT', '3306'); }
    public static function dbName(): string { return self::get('DB_NAME', 'tom_tat_tai_lieu'); }
    public static function dbUser(): string { return self::get('DB_USER', 'root'); }
    public static function dbPass(): string { return self::get('DB_PASS', ''); }
    public static function dbSsl(): bool { return strtolower(self::get('DB_SSL', 'false')) === 'true'; }
    public static function pythonUrl(): string { return rtrim(self::get('PYTHON_SERVICE_URL', 'http://127.0.0.1:8000'), '/'); }
    public static function pythonTimeout(): int { return max(3, (int) self::get('PYTHON_TIMEOUT_SECONDS', '15')); }
}
