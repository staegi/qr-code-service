<?php

declare(strict_types=1);

namespace App\Support\Labels;

use App\Enums\LabelLayout;
use App\Enums\LabelOutput;
use Endroid\QrCode\Bacon\MatrixFactory;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use InvalidArgumentException;

/**
 * Writes labels in ZPL for Zebra printers. The printer draws the QR code and
 * the text itself, so the output is a few hundred bytes per label instead of an
 * image, and the code prints as sharp as the printer can.
 */
final class ZplLabelWriter
{
    /** Also the quiet zone around the code, which scanners need to find it. */
    private const PADDING_MM = 2;

    private const GAP_MM = 1.5;

    private const FONT_MM = 2.5;

    private const STRONG_SCALE = 1.5;

    private const LINE_SPACING = 1.2;

    /**
     * Width of a character of the printer's font 0 relative to its height. The
     * font is proportional, so this is a little generous: text is cut a bit
     * early rather than running off the label.
     */
    private const CHAR_WIDTH = 0.55;

    /** Three dots, since not every printer font has "…". */
    private const ELLIPSIS = '...';

    /** The printer's limits for the size of a module (^BQ magnification). */
    private const MIN_MAGNIFICATION = 1;

    private const MAX_MAGNIFICATION = 10;

    /** @param  list<Label>  $labels */
    public function write(LabelFormat $format, array $labels): LabelFile
    {
        if ($format->output !== LabelOutput::Zpl || $format->dotsPerMm === null) {
            throw new InvalidArgumentException("Label format {$format->id} is no ZPL format.");
        }
        if ($format->layout !== LabelLayout::Beside) {
            throw new InvalidArgumentException("ZPL labels have the text beside the code, format {$format->id} wants {$format->layout->value}.");
        }

        $zpl = implode('', array_map(fn (Label $label): string => $this->label($format->dotsPerMm, $format, $label), $labels));

        return new LabelFile($zpl, 'text/plain; charset=utf-8');
    }

    private function label(int $dotsPerMm, LabelFormat $format, Label $label): string
    {
        $dots = static fn (float $mm): int => (int) round($mm * $dotsPerMm);
        $width = $dots($format->width);
        $height = $dots($format->height);
        $padding = $dots(self::PADDING_MM);

        $modules = $this->moduleCount($label->url);
        $codeRoom = min($height - 2 * $padding, (int) floor($width * LabelFormat::MAX_CODE_SHARE));
        $magnification = max(self::MIN_MAGNIFICATION, min(self::MAX_MAGNIFICATION, intdiv($codeRoom, $modules)));
        $codeSize = $magnification * $modules;

        $textLeft = $padding + $codeSize + $dots(self::GAP_MM);
        $textWidth = $width - $textLeft - $padding;
        $font = $dots(self::FONT_MM);

        $commands = [
            '^XA',
            // UTF-8, so names like „Müller“ print correctly.
            '^CI28',
            "^PW{$width}",
            "^LL{$height}",
            // Byte mode with the length given, so the printer encodes exactly what
            // the size above was computed for; error correction "high".
            sprintf('^FO%d,%d^BQN,2,%d^FH^FDHM,B%04d%s^FS', $padding, intdiv($height - $codeSize, 2), $magnification, strlen($label->url), self::escape($label->url)),
        ];

        $lines = array_map(fn (TextLine $line): TextLine => $this->fit($line, $textWidth, $font), $label->lines);
        $lineHeights = array_map(fn (TextLine $line): int => (int) round($this->tallest($line, $font) * self::LINE_SPACING), $lines);
        $y = intdiv($height - array_sum($lineHeights), 2);
        foreach ($lines as $index => $line) {
            $x = $textLeft;
            foreach ($line->parts as $part) {
                $size = $this->fontSize($part, $font);
                // Parts of a line share their baseline.
                $commands[] = sprintf('^FO%d,%d^A0N,%d,%d^FH^FD%s^FS', $x, $y + $lineHeights[$index] - $size, $size, $size, self::escape($part->text));
                $x += $this->textWidth($part->text, $size);
            }
            $y += $lineHeights[$index];
        }
        $commands[] = '^XZ';

        return implode("\n", $commands)."\n";
    }

    /** Edge length of the code in modules, as the printer will draw it. */
    private function moduleCount(string $url): int
    {
        return (new MatrixFactory)->create(new QrCode($url, errorCorrectionLevel: ErrorCorrectionLevel::High))->getBlockCount();
    }

    /** Cuts the line with an ellipsis where it would run off the label. */
    private function fit(TextLine $line, int $available, int $font): TextLine
    {
        $width = array_sum(array_map(fn (TextPart $part): float => $this->textWidth($part->text, $this->fontSize($part, $font)), $line->parts));
        if ($width <= $available) {
            return $line;
        }

        $budget = $available - $this->textWidth(self::ELLIPSIS, $font);
        $parts = [];
        foreach ($line->parts as $part) {
            $charWidth = $this->textWidth('x', $this->fontSize($part, $font));
            $fitting = max(0, min(mb_strlen($part->text), (int) floor($budget / $charWidth)));
            $budget -= $fitting * $charWidth;
            if ($fitting < mb_strlen($part->text)) {
                $parts[] = new TextPart(rtrim(mb_substr($part->text, 0, $fitting)).self::ELLIPSIS, $part->strong);
                break;
            }
            $parts[] = $part;
        }

        return new TextLine($parts);
    }

    private function tallest(TextLine $line, int $font): int
    {
        return max([$font, ...array_map(fn (TextPart $part): int => $this->fontSize($part, $font), $line->parts)]);
    }

    private function fontSize(TextPart $part, int $font): int
    {
        return $part->strong ? (int) round($font * self::STRONG_SCALE) : $font;
    }

    private function textWidth(string $text, int $size): float
    {
        return mb_strlen($text) * $size * self::CHAR_WIDTH;
    }

    /** Hex for the characters ZPL reads as commands (^FH with "_" as escape). */
    private static function escape(string $text): string
    {
        return strtr($text, ['_' => '_5F', '^' => '_5E', '~' => '_7E']);
    }
}
