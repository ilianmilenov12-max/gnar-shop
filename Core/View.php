<?php

namespace Core;

class View
{
    /**
     * Рендира view в общия layout (App/View/layout.phtml).
     *
     * @param string $name   път спрямо App/View/ без .phtml
     * @param array  $data   променливи за view-то
     * @param array  $layout pageTitle, metaDescription, active, bodyClass,
     *                       extraHead, extraScripts, noHeader, noFooter
     */
    public static function page(string $name, array $data = [], array $layout = [])
    {
        $basePath = __DIR__ . '/../' . Boot::$projectName . '/View/';

        $data['assetsPath'] = rtrim(Url::base(), '/') . '/assets';
        $data['baseUrl'] = Config::get('baseUrl');

        if (Config::get('env') === 'dev') {
            header('Cache-Control: no-cache, no-store, must-revalidate');
        }

        extract($data);
        ob_start();
        require $basePath . $name . '.phtml';
        $content = ob_get_clean();

        $assetsPath      = $data['assetsPath'];
        $pageTitle       = $layout['pageTitle'] ?? null;
        $metaDescription = $layout['metaDescription'] ?? 'Уши за дерайльор и ендуро консумативи. Казваме ти кое пасва.';
        $active          = $layout['active'] ?? null;
        $bodyClass       = $layout['bodyClass'] ?? '';
        $extraHead       = $layout['extraHead'] ?? '';
        $extraScripts    = $layout['extraScripts'] ?? '';
        $noHeader        = $layout['noHeader'] ?? false;
        $noFooter        = $layout['noFooter'] ?? false;

        require $basePath . 'layout.phtml';
    }

    /** Рендира частичен view и го връща като string. */
    public static function render(string $path, array $data = []): string
    {
        $file = __DIR__ . '/../' . Boot::$projectName . '/View/' . $path . '.phtml';
        if (!file_exists($file)) return '';

        $data['assetsPath'] = rtrim(Url::base(), '/') . '/assets';
        extract($data);
        ob_start();
        include $file;
        return ob_get_clean();
    }
}
