<?php

namespace App\Models;

use Core\Model;

/** „Не знам кое ухо ми трябва" — заявка със снимка. */
class Inquiry extends Model
{
    protected static $table = 'inquiries';

    public static function recent(int $limit = 50): array
    {
        return self::query("SELECT * FROM inquiries ORDER BY created_at DESC LIMIT $limit");
    }

    public static function openCount(): int
    {
        return self::count("status = 'new'");
    }
}
