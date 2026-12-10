<?php

declare(strict_types=1);

namespace App\Support\Labels;

use App\Enums\LabelLayout;
use App\Enums\LabelOutput;
use InvalidArgumentException;

/** One label format of the configuration (config/labels.php). Measures in millimetres. */
final readonly class LabelFormat
{
    /**
     * Beside the code, the code takes at most this share of the label width, so
     * the text keeps room for a customer name.
     */
    public const MAX_CODE_SHARE = 0.45;

    /**
     * @param  positive-int  $columns
     * @param  positive-int  $rows
     */
    public function __construct(
        public string $id,
        public LabelOutput $output,
        public LabelLayout $layout,
        public float $width,
        public float $height,
        public int $columns = 1,
        public int $rows = 1,
        public float $gapX = 0,
        public float $gapY = 0,
        public float $top = 0,
        public bool $framed = false,
        public ?int $dotsPerMm = null,
    ) {
        if ($width <= 0 || $height <= 0) {
            throw new InvalidArgumentException("Label format {$id} needs a positive size.");
        }
        if ($output === LabelOutput::Zpl && ($dotsPerMm === null || $dotsPerMm < 1)) {
            throw new InvalidArgumentException("ZPL label format {$id} needs dots_per_mm.");
        }
    }

    /** @param  array<mixed>  $settings */
    public static function fromConfig(string $id, array $settings): self
    {
        $number = static function (string $key, float $default = 0) use ($id, $settings): float {
            $value = $settings[$key] ?? $default;
            if (! is_int($value) && ! is_float($value)) {
                throw new InvalidArgumentException("Label format {$id}: {$key} must be a number.");
            }

            return (float) $value;
        };
        $count = static function (string $key) use ($id, $settings): int {
            $value = $settings[$key] ?? 1;
            if (! is_int($value) || $value < 1) {
                throw new InvalidArgumentException("Label format {$id}: {$key} must be a whole number of at least 1.");
            }

            return $value;
        };
        $output = LabelOutput::tryFrom(is_string($settings['output'] ?? null) ? $settings['output'] : '');
        $layout = LabelLayout::tryFrom(is_string($settings['layout'] ?? null) ? $settings['layout'] : '');
        if ($output === null || $layout === null) {
            throw new InvalidArgumentException("Label format {$id} needs a known output and layout.");
        }
        $dotsPerMm = $settings['dots_per_mm'] ?? null;

        return new self(
            id: $id,
            output: $output,
            layout: $layout,
            width: $number('width'),
            height: $number('height'),
            columns: $count('columns'),
            rows: $count('rows'),
            gapX: $number('gap_x'),
            gapY: $number('gap_y'),
            top: $number('top'),
            framed: ($settings['framed'] ?? false) === true,
            dotsPerMm: is_int($dotsPerMm) ? $dotsPerMm : null,
        );
    }

    /** @return positive-int */
    public function perPage(): int
    {
        return $this->columns * $this->rows;
    }

    /** @return array{id: string, output: string, layout: string, width_mm: float, height_mm: float, per_page: int} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'output' => $this->output->value,
            'layout' => $this->layout->value,
            'width_mm' => $this->width,
            'height_mm' => $this->height,
            'per_page' => $this->perPage(),
        ];
    }
}
