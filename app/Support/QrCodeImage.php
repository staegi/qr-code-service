<?php

declare(strict_types=1);

namespace App\Support;

/** A drawn QR code. */
final readonly class QrCodeImage
{
    public function __construct(
        public string $content,
        public string $mimeType,
        public string $fileExtension,
    ) {}
}
