<?php

namespace App\Services;

use App\Models\Product;
use Core\Config;

/**
 * Количка в сесията: [product_id => qty].
 * Цените никога не идват от сесията — четат се от БД при всяко смятане.
 */
class Cart
{
    private const KEY = 'cart';

    public static function items(): array
    {
        return $_SESSION[self::KEY] ?? [];
    }

    public static function add(int $productId, int $qty = 1): void
    {
        $cart = self::items();
        $cart[$productId] = ($cart[$productId] ?? 0) + max(1, $qty);
        $_SESSION[self::KEY] = $cart;
    }

    public static function setQty(int $productId, int $qty): void
    {
        $cart = self::items();
        if ($qty <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $qty;
        }
        $_SESSION[self::KEY] = $cart;
    }

    public static function remove(int $productId): void
    {
        $cart = self::items();
        unset($cart[$productId]);
        $_SESSION[self::KEY] = $cart;
    }

    public static function clear(): void
    {
        unset($_SESSION[self::KEY]);
    }

    public static function count(): int
    {
        return array_sum(self::items());
    }

    public static function isEmpty(): bool
    {
        return self::count() === 0;
    }

    /** Редовете с актуални данни от БД. Изчистват се продукти, които вече не съществуват. */
    public static function lines(): array
    {
        $items = self::items();
        if (!$items) return [];

        $ids = array_map('intval', array_keys($items));
        $in = implode(',', $ids);
        $products = Product::attachImages(
            Product::query("SELECT * FROM products WHERE id IN ($in) AND is_active = 1")
        );

        $lines = [];
        foreach ($products as $p) {
            $qty = (int) $items[$p['id']];
            $lines[] = [
                'product' => $p,
                'qty'     => $qty,
                'total'   => (int) $p['price_cents'] * $qty,
            ];
        }
        return $lines;
    }

    /**
     * @param string $paymentMethod 'cod' | 'bank' — влияе на таксата за наложен платеж
     */
    public static function totals(string $paymentMethod = 'cod'): array
    {
        $lines = self::lines();
        $items = array_sum(array_column($lines, 'total'));

        $freeOver = (int) Config::shop('free_shipping_over_cents', 5000);
        $shipping = (int) Config::shop('shipping_fee_cents', 449);
        if ($items === 0) {
            $shipping = 0;
        } elseif ($freeOver > 0 && $items >= $freeOver) {
            $shipping = 0;
        }

        $codFee = ($paymentMethod === 'cod' && $items > 0) ? (int) Config::shop('cod_fee_cents', 100) : 0;

        $total = $items + $shipping + $codFee;

        return [
            'lines'          => $lines,
            'items_cents'    => $items,
            'shipping_cents' => $shipping,
            'cod_fee_cents'  => $codFee,
            'total_cents'    => $total,
            'vat_cents'      => Money::vatOf($total),
            'free_over'      => $freeOver,
            'missing_for_free' => max(0, $freeOver - $items),
        ];
    }

    /** Редовете във вида, в който се записват в order_items. */
    public static function toOrderItems(): array
    {
        $out = [];
        foreach (self::lines() as $l) {
            $out[] = [
                'product_id'       => (int) $l['product']['id'],
                'sku'              => $l['product']['sku'],
                'name'             => $l['product']['name'],
                'unit_price_cents' => (int) $l['product']['price_cents'],
                'qty'              => $l['qty'],
            ];
        }
        return $out;
    }
}
