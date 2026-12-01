<?php

namespace App\Services\Shop;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrService
{
    /** SVG — чёткий на любом экране и при печати. */
    public static function svg(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64'    => false,
            'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone'    => true,
            'quietzoneSize'   => 2,
            'svgUseFillAttributes' => true,
            'moduleValues'    => [],
        ]);
        return (new QRCode($options))->render($data);
    }
}
