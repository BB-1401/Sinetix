<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;

class QrCodeService
{
    public function toDataUri(string $payload, int $size = 200): string
    {
        if (class_exists(Builder::class)) {
            $builder = new Builder(
                writer: new SvgWriter(),
                data: $payload,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: $size,
                margin: 8,
            );

            return $builder->build()->getDataUri();
        }

        // Deterministic fallback SVG matrix if QR package is unavailable
        $hash = hash('sha256', $payload);
        $cells = 21;
        $cellSize = floor($size / ($cells + 2));
        $rects = '';
        for ($r = 0; $r < $cells; $r++) {
            for ($c = 0; $c < $cells; $c++) {
                $isFinder = ($r < 7 && $c < 7) || ($r < 7 && $c >= $cells - 7) || ($r >= $cells - 7 && $c < 7);
                $bit = $isFinder
                    ? (($r % 6 === 0 || $c % 6 === 0 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) ? 1 : 0)
                    : (hexdec($hash[($r * $cells + $c) % 64]) % 2);
                if ($bit) {
                    $x = ($c + 1) * $cellSize;
                    $y = ($r + 1) * $cellSize;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$cellSize}\" height=\"{$cellSize}\" fill=\"#000\"/>";
                }
            }
        }
        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$size}\" height=\"{$size}\" viewBox=\"0 0 {$size} {$size}\"><rect width=\"100%\" height=\"100%\" fill=\"#fff\"/>{$rects}</svg>";
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
