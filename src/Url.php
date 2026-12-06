<?php

namespace App;

class Url
{
    public static function basePath(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim($scriptDir, '/');
        if ($scriptDir === '' || $scriptDir === '.') {
            return '';
        }
        return $scriptDir;
    }

    public static function requestPath(): string
    {
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($rawPath, $base)) {
            $rawPath = substr($rawPath, strlen($base)) ?: '/';
        }
        if ($rawPath !== '/' && str_ends_with($rawPath, '/')) {
            $rawPath = rtrim($rawPath, '/');
        }
        return $rawPath;
    }

    public static function siteDomain(): string
    {
        try {
            $pdo = Database::connect();
            $dom = (string)($pdo->query("SELECT value FROM settings WHERE key = 'site_domain'")->fetchColumn() ?: '');
            if ($dom !== '') {
                return rtrim($dom, '/');
            }
        } catch (\Throwable $e) {
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
        return $scheme . '://' . $host . self::basePath();
    }

    public static function to(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $clean = '/' . ltrim($path, '/');
        return self::basePath() . $clean;
    }

    public static function full(string $path = '/'): string
    {
        return self::siteDomain() . '/' . ltrim($path, '/');
    }
}
