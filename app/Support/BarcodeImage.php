<?php

namespace App\Support;

use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeEan13;

/** A barcode as inline SVG for labels: EAN-13 when the code is one, otherwise Code 128 (any of the characters a product may have). */
class BarcodeImage
{
    public static function svg(string $code, int $height = 60): string
    {
        $type = Barcode::validEan13($code) ? new TypeEan13() : new TypeCode128();
        $barcode = $type->getBarcode($code);
        return (new SvgRenderer())->render($barcode, $barcode->getWidth() * 2, $height);
    }
}
