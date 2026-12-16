<?php
// Router за вградения PHP сървър — емулира .htaccess rewrite-а.
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

$file = __DIR__ . $uri;
if ($uri !== '/' && (is_file($file) || is_dir($file))) {
    return false;
}

$_GET['get'] = ltrim($uri, '/');
require __DIR__ . '/index.php';
