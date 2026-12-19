<?php

namespace App\Services;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\Image\GdImageBackEnd; // Tambahkan ini
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function generateSvg(string $data, int $size = 300): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($data);
    }

    public function generateProductQr(string $sku, int $size = 150): string
    {
        // Tetap simpel agar QR mudah di-scan di label kecil
        // Jika ingin JSON, pastikan size tidak terlalu kecil
        return $this->generateSvg($sku, $size);
    }
}
