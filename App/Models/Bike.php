<?php

namespace App\Models;

use Core\Model;

/**
 * Марки и модели колела + годините, за които има ухо в каталога.
 * Това е дървото, което храни finder-а.
 */
class Bike extends Model
{
    protected static $table = 'bike_brands';

    public static function brands(): array
    {
        return self::query(
            "SELECT bb.*, COUNT(DISTINCT bm.id) AS model_count
             FROM bike_brands bb
             LEFT JOIN bike_models bm ON bm.brand_id = bb.id
             GROUP BY bb.id
             ORDER BY bb.is_bulgarian DESC, bb.sort_order, bb.name"
        );
    }

    public static function brandBySlug(string $slug): ?array
    {
        return self::findBy('slug = :s', ['s' => $slug]);
    }

    /**
     * Цялото дърво марка → модели → диапазон години, като JSON за finder-а.
     * Годините идват от fitments, за да не предлагаме година без резултат.
     */
    public static function tree(): array
    {
        $rows = self::query(
            "SELECT bb.id AS brand_id, bb.slug AS brand_slug, bb.name AS brand_name, bb.is_bulgarian,
                    bm.id AS model_id, bm.name AS model_name, bm.discipline,
                    MIN(f.year_from) AS year_from, MAX(f.year_to) AS year_to
             FROM bike_brands bb
             JOIN bike_models bm ON bm.brand_id = bb.id
             JOIN fitments f ON f.bike_model_id = bm.id
             GROUP BY bm.id
             ORDER BY bb.is_bulgarian DESC, bb.name, bm.name"
        );

        $tree = [];
        foreach ($rows as $r) {
            $bid = $r['brand_id'];
            if (!isset($tree[$bid])) {
                $tree[$bid] = [
                    'id'           => (int) $bid,
                    'slug'         => $r['brand_slug'],
                    'name'         => $r['brand_name'],
                    'is_bulgarian' => (int) $r['is_bulgarian'],
                    'models'       => [],
                ];
            }
            $tree[$bid]['models'][] = [
                'id'         => (int) $r['model_id'],
                'name'       => $r['model_name'],
                'discipline' => $r['discipline'],
                'year_from'  => (int) $r['year_from'],
                'year_to'    => (int) $r['year_to'],
            ];
        }

        return array_values($tree);
    }

    public static function model(int $id): ?array
    {
        $rows = self::query(
            "SELECT bm.*, bb.name AS brand_name, bb.slug AS brand_slug
             FROM bike_models bm JOIN bike_brands bb ON bb.id = bm.brand_id
             WHERE bm.id = ?",
            [$id]
        );
        return $rows[0] ?? null;
    }
}
