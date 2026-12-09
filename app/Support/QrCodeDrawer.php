<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\QrCodeFormat;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;

/** Draws the QR code of a link. Same input, same image. */
final class QrCodeDrawer
{
    public const DEFAULT_SIZE = 512;

    public const MIN_SIZE = 128;

    public const MAX_SIZE = 2048;

    /** Quiet zone around the code, so scanners find its edges. */
    private const MARGIN = 16;

    /** Black, unless the operator gives the colour of their brand. */
    public const DEFAULT_FOREGROUND = '#000000';

    private const HEX_COLOR = '/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i';

    private readonly Color $foreground;

    /** @param  string  $foreground  colour of the modules as #rrggbb */
    public function __construct(string $foreground = self::DEFAULT_FOREGROUND)
    {
        if (preg_match(self::HEX_COLOR, $foreground, $parts) !== 1) {
            throw new \InvalidArgumentException("QR_FOREGROUND must be a colour like #111111, not \"{$foreground}\".");
        }
        $this->foreground = new Color(self::channel($parts[1]), self::channel($parts[2]), self::channel($parts[3]));
    }

    /** @return int<0, 255> two hex digits, which the pattern above guarantees */
    private static function channel(string $hex): int
    {
        return max(0, min(255, (int) hexdec($hex)));
    }

    public function draw(string $link, QrCodeFormat $format, int $size): QrCodeImage
    {
        $result = (new Builder(
            writer: $format->writer(),
            data: $link,
            // "High" survives a coffee stain or a worn table sticker.
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            // endroid adds the margin outside the size; the caller asked for the
            // whole edge length.
            size: $size - 2 * self::MARGIN,
            margin: self::MARGIN,
            foregroundColor: $this->foreground,
        ))->build();

        return new QrCodeImage($result->getString(), $result->getMimeType(), $format->value);
    }
}
