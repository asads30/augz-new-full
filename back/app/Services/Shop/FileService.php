<?php

namespace App\Services\Shop;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class FileService
{
    /** Фото товара → WebP 1600px + превью 640px (_sm) в public-диске. Возвращает URL основного файла. */
    public static function saveImage(string $sourcePath): string
    {
        $info = getimagesize($sourcePath);
        if (! $info) throw new ShopException('bad_file');
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG  => imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => imagecreatefromwebp($sourcePath),
            default        => throw new ShopException('bad_file'),
        };
        $name = 'shop/'.Str::random(20);
        // WebP, если GD собран с ним; иначе JPEG (на части хостингов WebP нет)
        $webp = function_exists('imagewebp');
        $ext = $webp ? 'webp' : 'jpg';
        foreach (['' => 1600, '_sm' => 640] as $suffix => $max) {
            $w = imagesx($src);
            $h = imagesy($src);
            $k = min(1, $max / max($w, $h));
            $dst = imagecreatetruecolor((int) round($w * $k), (int) round($h * $k));
            if ($webp) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            } else {
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
            ob_start();
            $webp ? imagewebp($dst, null, $suffix ? 78 : 84) : imagejpeg($dst, null, $suffix ? 80 : 86);
            Storage::disk('public')->put("{$name}{$suffix}.{$ext}", ob_get_clean());
            imagedestroy($dst);
        }
        imagedestroy($src);
        return asset("storage/{$name}.{$ext}");
    }

    public static function saveUploadedImage(UploadedFile $file): string
    {
        return self::saveImage($file->getRealPath());
    }

    /** PDF хранится в приватном диске (storage/app/private/shop-pdf), наружу не отдаётся. */
    public static function savePdf(string $sourcePath): string
    {
        $head = file_get_contents($sourcePath, false, null, 0, 5);
        if ($head !== '%PDF-') throw new ShopException('bad_file');
        // проверка, что FPDI сможет поставить водяной знак
        (new Fpdi())->setSourceFile($sourcePath);
        $path = 'shop-pdf/'.Str::random(24).'.pdf';
        Storage::disk('local')->put($path, file_get_contents($sourcePath));
        return $path;
    }

    /** Водяной знак «№ заказа + телефон» на каждой странице. Готовый файл кешируется на заказ. */
    public static function watermarked(string $pdfPath, int $orderId, string $phone, int $variantId): string
    {
        $cache = "shop-pdf-cache/{$orderId}-{$variantId}.pdf";
        $disk = Storage::disk('local');
        if ($disk->exists($cache)) return $disk->path($cache);

        $text = "DXU.UZ  Order #{$orderId}  {$phone}";
        $pdf = new Fpdi();
        $pdf->SetCreator('dxu.uz');
        $n = $pdf->setSourceFile($disk->path($pdfPath));
        for ($i = 1; $i <= $n; $i++) {
            $tpl = $pdf->importPage($i);
            $s = $pdf->getTemplateSize($tpl);
            $pdf->AddPage($s['orientation'], [$s['width'], $s['height']]);
            $pdf->useTemplate($tpl);
            // колонтитул внизу страницы
            $pdf->SetFont('Helvetica', '', 6.5);
            $pdf->SetTextColor(120, 120, 120);
            $pdf->Text(6, $s['height'] - 3, $text);
            // крупная полупрозрачная надпись по диагонали (ExtGState не нужен: светлый цвет)
            $pdf->SetFont('Helvetica', 'B', max(14, min($s['width'], $s['height']) / 9));
            $pdf->SetTextColor(238, 214, 188);
            self::rotatedText($pdf, $s['width'] * 0.14, $s['height'] * 0.62, $text, 32);
        }
        $disk->put($cache, $pdf->Output('S'));
        return $disk->path($cache);
    }

    private static function rotatedText(Fpdi $pdf, float $x, float $y, string $txt, float $angle): void
    {
        $k = $pdf->GetPageHeight() > 0 ? 72 / 25.4 : 1;
        $a = deg2rad($angle);
        $c = cos($a);
        $s = sin($a);
        $cx = $x * $k;
        $cy = ($pdf->GetPageHeight() - $y) * $k;
        // поворот через матрицу трансформации
        $out = sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy, -$cx, -$cy);
        $ref = new \ReflectionMethod($pdf, '_out');
        $ref->invoke($pdf, $out);
        $pdf->Text($x, $y, $txt);
        $ref->invoke($pdf, 'Q');
    }
}
