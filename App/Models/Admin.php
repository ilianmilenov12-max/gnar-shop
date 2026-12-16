<?php

namespace App\Models;

use Core\Model;

class Admin extends Model
{
    protected static $table = 'admins';

    public static function byEmail(string $email): ?array
    {
        return self::findBy('email = :e', ['e' => $email]);
    }

    public static function attempt(string $email, string $password): ?array
    {
        $admin = self::byEmail($email);
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            return null;
        }
        self::update($admin['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        return $admin;
    }

    public static function current(): ?array
    {
        $id = $_SESSION['admin_id'] ?? null;
        return $id ? (self::find($id) ?: null) : null;
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_id']);
    }
}
