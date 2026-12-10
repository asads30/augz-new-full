<?php

namespace App\Services\Registry;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Логотипы и фото реестра (ТЗ 4.3): растровые → WebP 800px + превью 320px (_sm);
 * SVG проверяется на безопасность и хранится как есть. Возвращает URL и предупреждения для админки.
 */
class Images
{
    private const MIN_SIDE = 400;

    public static function store(UploadedFile $file, string $folder): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        if ($ext === 'svg' || str_contains((string) $mime, 'svg')) {
            return self::storeSvg($file, $folder);
        }
        return self::storeRaster($file->getRealPath(), $folder);
    }

    private static function fail(string $msg): never
    {
        throw ValidationException::withMessages(['file' => $msg]);
    }

    /** SVG без скриптов, обработчиков событий, внешних ссылок и встроенного HTML. */
    public static function storeSvg(UploadedFile $file, string $folder): array
    {
        $svg = (string) file_get_contents($file->getRealPath());
        self::assertSafeSvg($svg);
        $name = "registry/{$folder}/".Str::random(20).'.svg';
        Storage::disk('public')->put($name, $svg);
        return ['url' => asset("storage/{$name}"), 'width' => null, 'height' => null, 'warnings' => []];
    }

    /** Общая проверка SVG (реестр и загрузки админки): без неё SVG со скриптом выполнится на api.dxu.uz. */
    public static function assertSafeSvg(string $svg): void
    {
        if (! $svg || ! preg_match('/<svg[\s>]/i', $svg)) self::fail('Файл не похож на SVG');
        $danger = [
            '/<script/i', '/\son[a-z]+\s*=/i', '/javascript:/i', '/<foreignObject/i', '/<iframe/i', '/<embed/i', '/<object/i',
            '/<!ENTITY/i', '/<!DOCTYPE/i', '/xlink:href\s*=\s*["\'](?!#)/i', '/\shref\s*=\s*["\'](?!#)/i', '/@import/i', '/url\(\s*["\']?(?!#)/i',
        ];
        foreach ($danger as $re) {
            if (preg_match($re, $svg)) self::fail('SVG содержит скрипты или внешние ссылки — сохраните его заново без них или загрузите PNG');
        }
    }

    public static function storeRaster(string $path, string $folder): array
    {
        $info = @getimagesize($path);
        if (! $info) self::fail('Не удалось прочитать картинку');
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            default        => self::fail('Нужен PNG, JPG, WebP или SVG'),
        };
        [$w, $h] = [imagesx($src), imagesy($src)];

        $warnings = [];
        if (max($w, $h) < self::MIN_SIDE) $warnings[] = "Картинка мелкая ({$w}×{$h}): нужна от ".self::MIN_SIDE.' px по длинной стороне — на сайте будет размыто';
        if (self::hasWhiteFrame($src, $w, $h)) $warnings[] = 'Вокруг логотипа белый фон: лучше PNG с прозрачным фоном';

        $webp = function_exists('imagewebp');
        $ext = $webp ? 'webp' : 'png';
        $name = "registry/{$folder}/".Str::random(20);
        foreach (['' => 800, '_sm' => 320] as $suffix => $max) {
            $k = min(1, $max / max($w, $h));
            $dst = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
            ob_start();
            $webp ? imagewebp($dst, null, $suffix ? 80 : 86) : imagepng($dst, null, 8);
            Storage::disk('public')->put("{$name}{$suffix}.{$ext}", ob_get_clean());
            imagedestroy($dst);
        }
        imagedestroy($src);
        return ['url' => asset("storage/{$name}.{$ext}"), 'width' => $w, 'height' => $h, 'warnings' => $warnings];
    }

    /** Все четыре угла непрозрачные и почти белые → логотип на белой подложке. */
    private static function hasWhiteFrame(\GdImage $img, int $w, int $h): bool
    {
        foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$x, $y]) {
            $c = imagecolorsforindex($img, imagecolorat($img, $x, $y));
            if ($c['alpha'] > 10 || $c['red'] < 245 || $c['green'] < 245 || $c['blue'] < 245) return false;
        }
        return true;
    }

    /** PDF/скан в приватный диск (наружу не отдаётся без проверки). */
    public static function storePrivate(UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) self::fail('Нужен PDF, JPG или PNG');
        if ($ext === 'pdf' && file_get_contents($file->getRealPath(), false, null, 0, 5) !== '%PDF-') self::fail('Файл не похож на PDF');
        $path = "registry-private/{$folder}/".Str::random(24).".{$ext}";
        Storage::disk('local')->put($path, file_get_contents($file->getRealPath()));
        return $path;
    }
}
