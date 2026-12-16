<?php

namespace App\Services;

/**
 * Качване и съхранение на продуктови снимки.
 *
 * Продуктовите снимки са публични и се искат на всяко зареждане на каталога,
 * затова стоят в `assets/img/products/` и се сервират директно от Apache.
 * (Снимките от запитванията са друго — те са лични и минават през PHP route.)
 *
 * Ако е налично GD, снимката се смалява до MAX_EDGE. Без GD файлът се записва
 * както е качен — телефонните снимки са 3–8 MB, което е прекалено за листинг.
 * Включва се с един ред в Dockerfile-а:
 *     RUN docker-php-ext-configure gd --with-jpeg && docker-php-ext-install gd
 */
class ProductPhoto
{
    public const DIR = 'assets/img/products';

    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_EDGE  = 1400;
    private const JPEG_QUALITY = 82;

    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Записва един качен файл. Връща името му или null плюс причината.
     *
     * @param  array $upload  един елемент от $_FILES
     * @return array{file: ?string, error: ?string}
     */
    public static function store(array $upload, string $sku): array
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['file' => null, 'error' => null];
        }

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            return ['file' => null, 'error' => 'Качването се разпадна (код ' . $upload['error'] . ').'];
        }

        if ($upload['size'] > self::MAX_BYTES) {
            return ['file' => null, 'error' => 'Файлът е над 8 MB.'];
        }

        $mime = mime_content_type($upload['tmp_name']);
        if (!isset(self::ALLOWED[$mime])) {
            return ['file' => null, 'error' => 'Приемам само JPG, PNG и WebP.'];
        }

        $dir = self::dir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['file' => null, 'error' => 'Няма достъп до папката за снимки.'];
        }

        $ext  = self::ALLOWED[$mime];
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $sku ?: 'produkt'));
        $name = trim($base, '-') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        $path = $dir . '/' . $name;

        if (!move_uploaded_file($upload['tmp_name'], $path)) {
            return ['file' => null, 'error' => 'Файлът не можа да се запише.'];
        }

        self::shrink($path, $mime);

        return ['file' => $name, 'error' => null];
    }

    /** Трие файла от диска; липсващ файл не е грешка. */
    public static function remove(string $file): void
    {
        $path = self::dir() . '/' . basename($file);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /** Пътят за `src` атрибута. */
    public static function url(string $file): string
    {
        return \Core\Url::asset('img/products/' . basename($file));
    }

    public static function canShrink(): bool
    {
        return extension_loaded('gd');
    }

    private static function dir(): string
    {
        return dirname(__DIR__, 2) . '/' . self::DIR;
    }

    /** Смалява до MAX_EDGE по дългата страна, ако има GD. */
    private static function shrink(string $path, string $mime): void
    {
        if (!self::canShrink()) {
            return;
        }

        [$w, $h] = getimagesize($path) ?: [0, 0];
        if (!$w || !$h || max($w, $h) <= self::MAX_EDGE) {
            return;
        }

        $ratio = self::MAX_EDGE / max($w, $h);
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);

        $src = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png'  => imagecreatefrompng($path),
            'image/webp' => imagecreatefromwebp($path),
        };
        if (!$src) {
            return;
        }

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        match ($mime) {
            'image/jpeg' => imagejpeg($dst, $path, self::JPEG_QUALITY),
            'image/png'  => imagepng($dst, $path, 6),
            'image/webp' => imagewebp($dst, $path, self::JPEG_QUALITY),
        };

        imagedestroy($src);
        imagedestroy($dst);
    }
}
