<?php

namespace Core;

class Url
{
    private static ?string $basePath = null;

    public static function base(): string
    {
        if (self::$basePath === null) {
            $bp = Config::get('basePath');

            if ((!is_string($bp) || $bp === '') && !empty($_SERVER['SCRIPT_NAME'])) {
                $dir = str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME']));
                if ($dir !== '' && $dir !== '.') {
                    $bp = $dir;
                }
            }

            if (!is_string($bp) || $bp === '') {
                $baseUrl = (string) Config::get('baseUrl');
                $path = $baseUrl !== '' ? parse_url($baseUrl, PHP_URL_PATH) : '/';
                $bp = is_string($path) && $path !== '' ? $path : '/';
            }

            $bp = '/' . trim($bp, '/') . '/';
            if ($bp === '//') $bp = '/';
            self::$basePath = $bp;
        }
        return self::$basePath;
    }

    public static function to(string $path = ''): string
    {
        return self::base() . ltrim($path, '/');
    }

    public static function asset(string $path = ''): string
    {
        return self::base() . 'assets/' . ltrim($path, '/');
    }

    public static function absolute(string $path = ''): string
    {
        $baseUrl = (string) Config::get('baseUrl');
        if ($baseUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseUrl = $scheme . '://' . $host . self::base();
        }
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    public static function redirect(string $path = ''): void
    {
        header('Location: ' . self::to($path));
        exit;
    }
}
