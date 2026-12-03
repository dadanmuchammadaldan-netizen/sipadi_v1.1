<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class DocumentVerificationQrService
{
    public static function dataUri(string $url, int $size = 180): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd
        );

        $svg = (new Writer($renderer))->writeString($url);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
