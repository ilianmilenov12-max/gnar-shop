<?php

chdir(__DIR__);

require __DIR__ . '/autoload.php';
require __DIR__ . '/Core/Boot.php';

error_reporting(E_ALL);

if (\Core\Config::get('env') === 'prod') {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
} else {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
}

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => \Core\Url::base(),
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

\Core\Boot::boot();
