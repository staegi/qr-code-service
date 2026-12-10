<?php

declare(strict_types=1);

namespace App\Support\Labels;

/** Printed labels: a PDF of sheets or the ZPL for a label printer. */
final readonly class LabelFile
{
    public function __construct(public string $content, public string $mimeType) {}
}
