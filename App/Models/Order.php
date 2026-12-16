<?php

namespace App\Models;

use Core\Db;
use Core\Model;

class Order extends Model
{
    protected static $table = 'orders';

    public const STATUSES = [
        'new'       => 'Нова',
        'confirmed' => 'Потвърдена',
        'shipped'   => 'Изпратена',
        'done'      => 'Приключена',
        'cancelled' => 'Отказана',
    ];

    public static function byCode(string $code): ?array
    {
        return self::findBy('code = :c', ['c' => $code]);
    }

    public static function items(int $orderId): array
    {
        return self::query("SELECT * FROM order_items WHERE order_id = ? ORDER BY id", [$orderId]);
    }

    /**
     * Записва поръчката и редовете ѝ в една транзакция и намалява наличността.
     *
     * @param array $data  колоните на orders без code
     * @param array $items [['product_id','sku','name','unit_price_cents','qty'], ...]
     */
    public static function place(array $data, array $items): string
    {
        $pdo = Db::load();
        $pdo->beginTransaction();

        try {
            $code = self::generateCode();
            $data['code'] = $code;
            $orderId = (int) self::insert($data);

            $itemStm = $pdo->prepare(
                "INSERT INTO order_items (order_id, product_id, sku, name, unit_price_cents, qty, total_cents)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stockStm = $pdo->prepare(
                "UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?"
            );

            foreach ($items as $it) {
                $itemStm->execute([
                    $orderId,
                    $it['product_id'],
                    $it['sku'],
                    $it['name'],
                    $it['unit_price_cents'],
                    $it['qty'],
                    $it['unit_price_cents'] * $it['qty'],
                ]);
                $stockStm->execute([$it['qty'], $it['product_id']]);
            }

            $pdo->commit();
            return $code;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    private static function generateCode(): string
    {
        return 'GNR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    public static function recent(int $limit = 50): array
    {
        return self::query("SELECT * FROM orders ORDER BY created_at DESC LIMIT $limit");
    }

    public static function stats(): array
    {
        $rows = self::query(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_cents), 0) AS total
             FROM orders WHERE status <> 'cancelled'"
        );
        return $rows[0] ?? ['cnt' => 0, 'total' => 0];
    }
}
