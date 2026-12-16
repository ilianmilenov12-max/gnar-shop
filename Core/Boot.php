<?php

namespace Core;

use Exception;

/**
 * Рутиране: /{controller}/{action}/{param}/...
 *
 * Освен стандартния pattern има два вида alias-и:
 *   - GREEDY_ROUTES  — хващат целия път след себе си (SEO slug URL-и:
 *                      /produkt/uho-pilo-d24, /katalog/ushi-za-derailyor)
 *   - CONTROLLER_MAP — само преименуват първия сегмент към клас
 *                      (/kolichka/add → Cart::add)
 */
class Boot
{
    public static $projectName = null;
    private static $controllerName = null;
    private static $actionName = null;

    /** Първи сегмент → [Controller, action]; останалите сегменти стават параметри. */
    private const GREEDY_ROUTES = [
        'katalog'  => ['Catalog', 'index'],
        'produkt'  => ['Catalog', 'show'],
        'marka'    => ['Catalog', 'brand'],
        'stranica' => ['Page', 'index'],
    ];

    /** Български URL сегмент → английско име на контролер. */
    private const CONTROLLER_MAP = [
        'kolichka' => 'Cart',
        'poruchka' => 'Checkout',
    ];

    public static function boot()
    {
        self::splitUrl();

        try {
            self::main();
        } catch (Exception $e) {
            if (Config::get('env') === 'prod') {
                http_response_code(500);
                echo '<h3>Упс, нещо се обърка</h3><p>Опитай пак след минута.</p>';
            } else {
                http_response_code(500);
                echo '<h3>Error</h3><p>' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
            }
        }
    }

    private static function main()
    {
        $controllerName = '\\' . self::$projectName . '\\Controllers\\' . self::$controllerName;
        $actionName = self::dashesToCamelCase(self::$actionName);

        if (!class_exists($controllerName)) {
            self::notFound('Контролерът не е намерен: ' . self::$controllerName);
            return;
        }

        if (!method_exists($controllerName, $actionName)) {
            self::notFound('Action-ът липсва: ' . self::$controllerName . '::' . $actionName);
            return;
        }

        Input::init();

        $init = '\\' . self::$projectName . '\\Controllers\\Init';
        if (class_exists($init)) {
            $ok = call_user_func([$init, 'action'], self::$controllerName, $actionName);
            if (!$ok) return;
        }

        $class = new $controllerName;
        call_user_func([$class, $actionName]);
    }

    private static function notFound(string $debug): void
    {
        http_response_code(404);
        $err = '\\' . self::$projectName . '\\Controllers\\Errors';
        if (class_exists($err)) {
            (new $err)->notFound($debug);
            return;
        }
        echo '<h1>404</h1><p>' . htmlspecialchars($debug) . '</p>';
    }

    public static function getController() { return self::$controllerName; }
    public static function getAction() { return self::$actionName; }

    private static function splitUrl()
    {
        self::$projectName = Config::get('projectName') ?: 'App';

        $raw = $_GET['get'] ?? '';

        // Ако Apache е подал и base path-а, махаме го.
        $basePath = trim(Url::base(), '/');
        if ($basePath !== '' && (str_starts_with($raw, $basePath . '/') || $raw === $basePath)) {
            $raw = ltrim(substr($raw, strlen($basePath)), '/');
            $_GET['get'] = $raw;
        }

        if ($raw === '') {
            self::$controllerName = 'Home';
            self::$actionName = 'index';
            return;
        }

        $url = rtrim(filter_var($raw, FILTER_SANITIZE_URL), '/');
        $url = explode('/', $url);

        $first = $url[0] ?? 'home';
        $second = $url[1] ?? null;

        if (isset(self::GREEDY_ROUTES[$first])) {
            [self::$controllerName, self::$actionName] = self::GREEDY_ROUTES[$first];
            return;
        }

        self::$controllerName = self::CONTROLLER_MAP[$first]
            ?? ucfirst(self::dashesToCamelCase($first));
        self::$actionName = $second ?: 'index';
    }

    private static function dashesToCamelCase($string, $capitalizeFirst = false)
    {
        $str = str_replace('-', '', ucwords($string ?? '', '-'));
        return $capitalizeFirst ? $str : lcfirst($str);
    }
}
