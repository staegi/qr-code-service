<?php

declare(strict_types=1);

namespace App\Support\Labels;

/** One line of text on a label. */
final readonly class TextLine
{
    /** @param  list<TextPart>  $parts */
    public function __construct(public array $parts) {}

    /** @param  array<mixed>  $parts  validated [{text, strong?}, …] */
    public static function fromInput(array $parts): self
    {
        $line = [];
        foreach ($parts as $part) {
            if (is_array($part) && is_string($part['text'] ?? null)) {
                $line[] = new TextPart($part['text'], ($part['strong'] ?? false) == true);
            }
        }

        return new self($line);
    }

    /** Length in characters, not bytes, so „Müller“ counts six. */
    public function length(): int
    {
        return array_sum(array_map(fn (TextPart $part): int => mb_strlen($part->text), $this->parts));
    }
}
