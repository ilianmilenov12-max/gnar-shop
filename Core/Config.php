<?php

namespace Core;

/**
 * Конфигурация от configs/app/config.json.
 *
 * Config::get('env')            → стойност от корена
 * Config::shop('vat_rate', 20)  → стойност от секцията "shop"
 */
class Config
{
    private static ?array $data = null;

    public static function get($key, $default = '')
    {
        if (self::$data === null) {
            $configFile = __DIR__ . '/../configs/app/config.json';
            if (!file_exists($configFile)) {
                throw new \Exception('Липсва configs/app/config.json. Копирай config.example.json.');
            }
            self::$data = json_decode(file_get_contents($configFile), true) ?? [];
        }

        return self::$data[$key] ?? $default;
    }

    public static function shop(string $key, $default = null)
    {
        $shop = self::get('shop', []);
        return is_array($shop) && array_key_exists($key, $shop) ? $shop[$key] : $default;
    }

    public static function clear(): void
    {
        self::$data = null;
    }
}
