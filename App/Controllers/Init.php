<?php

namespace App\Controllers;

use App\Models\Admin;
use Core\Url;

/**
 * Изпълнява се преди всеки action. Връща false, за да спре заявката.
 */
class Init
{
    /** Action-и в Admin, достъпни без вход. */
    private const PUBLIC_ADMIN_ACTIONS = ['login', 'logout'];

    public static function action(string $controller, string $action): bool
    {
        if ($controller === 'Admin' && !in_array($action, self::PUBLIC_ADMIN_ACTIONS, true)) {
            if (!Admin::isLoggedIn()) {
                Url::redirect('admin/login');
                return false;
            }
        }

        return true;
    }
}
