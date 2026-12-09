<?php

declare(strict_types=1);

namespace App\Enums;

use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Writer\WriterInterface;

enum QrCodeFormat: string
{
    /** Scales freely, best for print. */
    case Svg = 'svg';

    case Png = 'png';

    public function writer(): WriterInterface
    {
        return match ($this) {
            self::Svg => new SvgWriter,
            self::Png => new PngWriter,
        };
    }
}
