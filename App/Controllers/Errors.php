<?php

namespace App\Controllers;

use Core\Config;
use Core\Controller;
use Core\View;

class Errors extends Controller
{
    public function notFound(string $debug = '')
    {
        http_response_code(404);

        View::page('_shared/404', [
            'debug' => Config::get('env') === 'dev' ? $debug : '',
        ], [
            'pageTitle' => 'Страницата не е намерена',
        ]);
    }

    public function index()
    {
        $this->notFound();
    }
}
