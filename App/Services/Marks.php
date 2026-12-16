<?php

namespace App\Services;

/**
 * SVG пътищата на лого системата (gnar-shop-logo-system.html, v1) —
 * единственият източник за знака. Ползват се и от логото (`_shared/mark`),
 * и от заместващите продуктови изображения (`_shared/product-image`),
 * за да не се разминат някога.
 *
 * Всички са в координатна система 100×110.
 */
class Marks
{
    /** Силуетът на ухото — ъглова пластина. */
    public const BODY = 'M26 6 L64 12 C74 26 80 48 80 66 C80 88 66 104 46 104 C34 104 24 96 20 82 C16 62 18 26 26 6 Z';

    /** Двата монтажни отвора. Отпадат под 32px, иначе се запълват. */
    public const HOLES = 'M31 31 a5 5 0 1 0 10 0 a5 5 0 1 0 -10 0 Z M51 33 a5 5 0 1 0 10 0 a5 5 0 1 0 -10 0 Z';

    /** Окото за болта — пълен размер. */
    public const EYE = 'M34 72 a16 16 0 1 0 32 0 a16 16 0 1 0 -32 0 Z';

    /** Свито око за 16px. */
    public const EYE_SMALL = 'M36 72 a14 14 0 1 0 28 0 a14 14 0 1 0 -28 0 Z';

    /**
     * @param string $variant full | simple | micro
     */
    public static function hanger(string $variant = 'full'): string
    {
        return match ($variant) {
            'micro'  => self::BODY . ' ' . self::EYE_SMALL,
            'simple' => self::BODY . ' ' . self::EYE,
            default  => self::BODY . ' ' . self::HOLES . ' ' . self::EYE,
        };
    }
}
