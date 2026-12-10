<?php

namespace App\Services\Media;

use App\Services\Registry\Images;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Картинки из админки (новости, страницы, партнёры…) → WebP не больше 1920 px по длинной стороне.
 * Поворот по EXIF учитывается (фото с телефона). Если WebP вышел не меньше исходника и менять
 * размер не нужно — хранится исходник. GIF (анимация) хранится как есть, SVG — после проверки.
 * Если GD не справился (CMYK, анимированный WebP, слишком большая картинка) — исходник как раньше.
 *
 * $og = true — рядом кладётся JPEG 1200 px с тем же именем (<имя>.jpg): превью ссылок для соцсетей,
 * не все из них показывают WebP. Его отдаёт NewsArticleResource::og_image.
 */
class WebImage
{
    public const MAX_SIDE = 1920;
    public const OG_WIDTH = 1200;
    private const MAX_PIXELS = 60_000_000;

    public static function store(UploadedFile $file, string $folder, bool $og = false): string
    {
        $path = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'svg' || str_contains((string) $file->getMimeType(), 'svg')) {
            Images::assertSafeSvg((string) file_get_contents($path));
            return asset('storage/'.$file->storeAs($folder, Str::random(40).'.svg', 'public'));
        }

        try {
            $saved = self::convert($path, $folder, $og);
            if ($saved) return asset("storage/{$saved}");
        } catch (\Throwable $e) {
            Log::warning('WebImage: не удалось перекодировать, сохраняю исходник', ['error' => $e->getMessage()]);
        }

        return asset('storage/'.$file->store($folder, 'public'));
    }

    /** Путь на public-диске или null, если формат не трогаем. */
    private static function convert(string $path, string $folder, bool $og): ?string
    {
        if (! function_exists('imagewebp')) return null;
        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;
        if ($info[0] * $info[1] > self::MAX_PIXELS) return null;

        if ((int) ini_get('memory_limit') > 0 && (int) ini_get('memory_limit') < 512) {
            ini_set('memory_limit', '512M');
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
        };
        if (! $src) return null;

        $orientation = $info[2] === IMAGETYPE_JPEG ? self::jpegOrientation($path) : 1;
        $src = self::orient($src, $orientation);

        [$w, $h] = [imagesx($src), imagesy($src)];
        $k = min(1, self::MAX_SIDE / max($w, $h));
        $webp = self::encode($src, $w, $h, $k, fn ($img) => imagewebp($img, null, $info[2] === IMAGETYPE_PNG ? 90 : 82), true);

        $name = $folder.'/'.Str::random(40);
        $disk = Storage::disk('public');

        // ничего не уменьшали и не поворачивали, а WebP не легче — оставляем исходник
        if ($k >= 1 && $orientation === 1 && strlen($webp) >= filesize($path)) {
            $ext = image_type_to_extension($info[2], false) === 'jpeg' ? 'jpg' : image_type_to_extension($info[2], false);
            $saved = "{$name}.{$ext}";
            $disk->put($saved, file_get_contents($path));
        } else {
            $saved = "{$name}.webp";
            $disk->put($saved, $webp);
        }

        if ($og && str_ends_with($saved, '.webp')) {
            $kog = min(1, self::OG_WIDTH / $w);
            $disk->put("{$name}.jpg", self::encode($src, $w, $h, $kog, fn ($img) => imagejpeg($img, null, 85), false));
        }

        imagedestroy($src);
        return $saved;
    }

    private static function encode(\GdImage $src, int $w, int $h, float $k, callable $write, bool $alpha): string
    {
        $dst = imagecreatetruecolor(max(1, (int) round($w * $k)), max(1, (int) round($h * $k)));
        if ($alpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        ob_start();
        $write($dst);
        imagedestroy($dst);
        return (string) ob_get_clean();
    }

    /** Поворот по EXIF Orientation (1–8). imagerotate крутит против часовой стрелки. */
    private static function orient(\GdImage $img, int $o): \GdImage
    {
        if (in_array($o, [5, 6, 7, 8], true)) $img = imagerotate($img, $o === 8 ? 90 : -90, 0) ?: $img;
        if ($o === 3) $img = imagerotate($img, 180, 0) ?: $img;
        if ($o === 2 || $o === 5) imageflip($img, IMG_FLIP_HORIZONTAL);
        if ($o === 4 || $o === 7) imageflip($img, IMG_FLIP_VERTICAL);
        return $img;
    }

    /**
     * Тег 0x0112 из APP1/Exif без расширения exif (его нет в образе).
     * Любая неожиданность в файле — 1 (без поворота).
     */
    public static function jpegOrientation(string $path): int
    {
        $d = (string) @file_get_contents($path, false, null, 0, 262144);
        $len = strlen($d);
        if ($len < 4 || substr($d, 0, 2) !== "\xFF\xD8") return 1;
        $p = 2;
        while ($p + 4 <= $len && $d[$p] === "\xFF") {
            $marker = ord($d[$p + 1]);
            $size = unpack('n', substr($d, $p + 2, 2))[1];
            if ($marker === 0xDA) return 1;
            if ($marker === 0xE1 && substr($d, $p + 4, 6) === "Exif\0\0") {
                $t = $p + 10;
                if ($t + 8 > $len) return 1;
                $le = substr($d, $t, 2) === 'II';
                $u16 = fn (int $o) => $o + 2 <= $len ? unpack($le ? 'v' : 'n', substr($d, $o, 2))[1] : 0;
                $u32 = fn (int $o) => $o + 4 <= $len ? unpack($le ? 'V' : 'N', substr($d, $o, 4))[1] : 0;
                $ifd = $t + $u32($t + 4);
                $n = $u16($ifd);
                for ($i = 0; $i < $n && $i < 64; $i++) {
                    $e = $ifd + 2 + $i * 12;
                    if ($u16($e) === 0x0112) {
                        $v = $u16($e + 8);
                        return $v >= 1 && $v <= 8 ? $v : 1;
                    }
                }
                return 1;
            }
            $p += 2 + $size;
        }
        return 1;
    }
}
