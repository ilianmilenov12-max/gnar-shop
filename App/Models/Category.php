<?php

namespace App\Models;

use Core\Model;

class Category extends Model
{
    protected static $table = 'categories';

    public static function bySlug(string $slug): ?array
    {
        return self::findBy('slug = :s', ['s' => $slug]);
    }

    public static function withCounts(): array
    {
        return self::query(
            "SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
             GROUP BY c.id
             ORDER BY c.sort_order"
        );
    }
}
