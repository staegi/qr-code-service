<?php

declare(strict_types=1);

namespace App\Support\Labels;

/**
 * One label: the link of its code and its text. Square layouts use top, bottom
 * and edge, the others lines; validation makes sure only those are given.
 */
final readonly class Label
{
    /**
     * @param  list<TextLine>  $bottom
     * @param  list<TextLine>  $lines
     */
    public function __construct(
        public string $url,
        public ?TextLine $top = null,
        public array $bottom = [],
        public ?TextLine $edge = null,
        public array $lines = [],
    ) {}

    /** @param  array<mixed>  $input  one validated entry of labels */
    public static function fromInput(array $input): self
    {
        $line = fn (mixed $parts): ?TextLine => is_array($parts) ? TextLine::fromInput($parts) : null;
        $lines = fn (mixed $list): array => is_array($list)
            ? array_values(array_map(fn (mixed $parts): TextLine => TextLine::fromInput(is_array($parts) ? $parts : []), $list))
            : [];

        return new self(
            url: is_string($input['url'] ?? null) ? $input['url'] : '',
            top: $line($input['top'] ?? null),
            bottom: $lines($input['bottom'] ?? null),
            edge: $line($input['edge'] ?? null),
            lines: $lines($input['lines'] ?? null),
        );
    }
}
