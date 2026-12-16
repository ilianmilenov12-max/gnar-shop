<?php

namespace App\Models;

use Core\Db;
use Core\Model;

class ProductImage extends Model
{
    protected static $table = 'product_images';

    /** Всички снимки на продукт, основната първа. */
    public static function forProduct(int $productId): array
    {
        return self::all('product_id = :pid', ['pid' => $productId], 'sort_order, id');
    }

    /**
     * Основните снимки на много продукти наведнъж — за листинга,
     * за да не става N+1 заявка на всяка карта.
     *
     * @param  int[] $productIds
     * @return array<int, string>  product_id => file
     */
    public static function primaryFor(array $productIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $productIds)));
        if (!$ids) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT pi.product_id, pi.file
                  FROM product_images pi
                  JOIN (
                        SELECT product_id, MIN(sort_order * 100000 + id) AS rank_key
                          FROM product_images
                         WHERE product_id IN ($in)
                      GROUP BY product_id
                  ) first
                    ON first.product_id = pi.product_id
                   AND first.rank_key = pi.sort_order * 100000 + pi.id";

        $stm = Db::load()->prepare($sql);
        $stm->execute($ids);

        $out = [];
        foreach ($stm->fetchAll() as $row) {
            $out[(int) $row['product_id']] = $row['file'];
        }

        return $out;
    }

    /** Добавя снимка най-отзад в реда. */
    public static function add(int $productId, string $file, ?string $alt = null): int
    {
        $next = (int) (self::all('product_id = :pid', ['pid' => $productId], 'sort_order DESC')[0]['sort_order'] ?? -1) + 1;

        return (int) self::insert([
            'product_id' => $productId,
            'file'       => $file,
            'alt'        => $alt,
            'sort_order' => $next,
        ]);
    }

    /** Вдига снимката най-отпред — тя става основната. */
    public static function makePrimary(int $id, int $productId): void
    {
        $stm = Db::load()->prepare(
            'UPDATE product_images SET sort_order = sort_order + 1 WHERE product_id = :pid'
        );
        $stm->execute(['pid' => $productId]);

        self::update($id, ['sort_order' => 0]);
    }
}
