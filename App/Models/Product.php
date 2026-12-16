<?php

namespace App\Models;

use Core\Model;

class Product extends Model
{
    protected static $table = 'products';

    public static function bySlug(string $slug): ?array
    {
        return self::findBy('slug = :s AND is_active = 1', ['s' => $slug]);
    }

    /**
     * Закача основната снимка към всеки ред като `image` (или null).
     * Минава през всички списъци, за да не пита базата за всяка карта поотделно.
     */
    public static function attachImages(array $rows): array
    {
        if (!$rows) {
            return $rows;
        }

        $primary = ProductImage::primaryFor(array_column($rows, 'id'));

        foreach ($rows as &$row) {
            $row['image'] = $primary[(int) $row['id']] ?? null;
        }

        return $rows;
    }

    public static function featured(int $limit = 6): array
    {
        return self::attachImages(self::query(
            "SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_featured = 1
             ORDER BY p.stock > 0 DESC, p.id
             LIMIT $limit"
        ));
    }

    /**
     * Листинг с филтри.
     *
     * @param array $f categorySlug, q, inStock (bool), bikeBrandSlug, sort
     */
    public static function listing(array $f = []): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (!empty($f['categorySlug'])) {
            $where[] = 'c.slug = :cat';
            $params['cat'] = $f['categorySlug'];
        }
        if (!empty($f['q'])) {
            $where[] = '(p.name LIKE :q OR p.sku LIKE :q OR p.summary LIKE :q
                        OR EXISTS (SELECT 1 FROM product_crossrefs x WHERE x.product_id = p.id AND x.code LIKE :q))';
            $params['q'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['inStock'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($f['bikeBrandSlug'])) {
            $where[] = 'EXISTS (SELECT 1 FROM fitments ft
                                JOIN bike_models bm ON bm.id = ft.bike_model_id
                                JOIN bike_brands bb ON bb.id = bm.brand_id
                                WHERE ft.product_id = p.id AND bb.slug = :bb)';
            $params['bb'] = $f['bikeBrandSlug'];
        }

        $order = match ($f['sort'] ?? '') {
            'price_asc'  => 'p.price_cents ASC',
            'price_desc' => 'p.price_cents DESC',
            'name'       => 'p.name ASC',
            default      => 'p.stock > 0 DESC, p.is_featured DESC, p.name ASC',
        };

        return self::attachImages(self::query(
            "SELECT p.*, c.slug AS category_slug, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY $order",
            $params
        ));
    }

    public static function crossrefs(int $productId): array
    {
        return self::query("SELECT * FROM product_crossrefs WHERE product_id = ? ORDER BY brand", [$productId]);
    }

    /** Всички колела, на които пасва даден продукт — за продуктовата страница. */
    public static function fitments(int $productId): array
    {
        return self::query(
            "SELECT bb.name AS brand, bm.name AS model, bm.discipline, f.year_from, f.year_to, f.note
             FROM fitments f
             JOIN bike_models bm ON bm.id = f.bike_model_id
             JOIN bike_brands bb ON bb.id = bm.brand_id
             WHERE f.product_id = ?
             ORDER BY bb.name, bm.name, f.year_from",
            [$productId]
        );
    }

    /** Finder: кои продукти пасват на модел + година. */
    public static function forBike(int $bikeModelId, int $year): array
    {
        return self::attachImages(self::query(
            "SELECT p.*, c.slug AS category_slug, c.name AS category_name, f.note
             FROM fitments f
             JOIN products p ON p.id = f.product_id AND p.is_active = 1
             JOIN categories c ON c.id = p.category_id
             WHERE f.bike_model_id = :m AND :y BETWEEN f.year_from AND f.year_to
             ORDER BY p.stock > 0 DESC, p.price_cents ASC",
            ['m' => $bikeModelId, 'y' => $year]
        ));
    }

    public static function related(int $productId, int $categoryId, int $limit = 4): array
    {
        return self::attachImages(self::query(
            "SELECT * FROM products
             WHERE is_active = 1 AND category_id = :c AND id <> :p
             ORDER BY stock > 0 DESC, RAND() LIMIT $limit",
            ['c' => $categoryId, 'p' => $productId]
        ));
    }

    /** Наличност в човешки думи. */
    public static function availability(array $p): array
    {
        if ((int) $p['stock'] > 0) {
            return ['in_stock', 'В наличност — изпращаме днес'];
        }
        $days = (int) $p['lead_time_days'] ?: 7;
        return ['on_order', 'По заявка — ' . $days . ' дни'];
    }
}
