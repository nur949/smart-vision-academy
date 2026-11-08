<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR code images for printing (SVG for print shops, PNG for everyday use). */
class QrMaker
{
    /** $robust uses the highest error correction, so a small icon over the centre still scans. */
    public static function svg(string $text, int $size = 600, bool $robust = false): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 42, 68))),
            new SvgImageBackEnd()
        );
        return (new Writer($renderer))->writeString($text, Encoder::DEFAULT_BYTE_MODE_ECODING, $robust ? ErrorCorrectionLevel::H() : null);
    }

    public static function png(string $text, int $size = 800): string
    {
        $renderer = new GDLibRenderer($size, 2, 'png', 9, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 42, 68)));
        return (new Writer($renderer))->writeString($text);
    }

    public static function dataUri(string $text, int $size = 240, bool $robust = false): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($text, $size, $robust));
    }
}
