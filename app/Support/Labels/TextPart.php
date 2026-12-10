<?php

declare(strict_types=1);

namespace App\Support\Labels;

/** A piece of a line; strong parts stand out, such as the digits people read out. */
final readonly class TextPart
{
    public function __construct(public string $text, public bool $strong = false) {}
}
