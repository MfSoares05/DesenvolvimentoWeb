<?php
declare(strict_types=1);

namespace App\Config;

final class Config
{
    public static function dbHost(): string { return (string) (getenv('DB_HOST') ?: 'db'); }
    public static function dbName(): string { return (string) (getenv('DB_NAME') ?: 'locadora_db'); }
    public static function dbUser(): string { return (string) (getenv('DB_USER') ?: 'root'); }
    public static function dbPass(): string { return (string) (getenv('DB_PASS') ?: '123456'); }

    /** Origens autorizadas para chamadas AJAX à API. */
    public static function corsAllowedOrigins(): array
    {
        $value = getenv('CORS_ALLOWED_ORIGINS');
        if (!is_string($value) || trim($value) === '') {
            return ['http://localhost:8080', 'http://127.0.0.1:8080'];
        }
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    /** Prefixo público da API no mesmo container. */
    public static function apiPrefix(): string
    {
        return rtrim((string) (getenv('API_PREFIX') ?: '/api'), '/');
    }
}
