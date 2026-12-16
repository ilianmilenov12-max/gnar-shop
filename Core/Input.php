<?php

namespace Core;

class Input
{
    private static array $params = [];

    public static function init()
    {
        self::$params = array_merge($_REQUEST, $_POST, $_GET);

        if (str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $json = json_decode(file_get_contents('php://input'), true);
            if (is_array($json)) {
                self::$params = array_merge(self::$params, $json);
            }
        }
    }

    public static function get(string $key, $default = null)
    {
        return self::$params[$key] ?? $default;
    }

    public static function str(string $key, string $default = ''): string
    {
        $v = self::get($key, $default);
        return is_scalar($v) ? trim((string) $v) : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::get($key, $default);
        return is_numeric($v) ? (int) $v : $default;
    }

    public static function getAll(): array
    {
        return self::$params;
    }
}
