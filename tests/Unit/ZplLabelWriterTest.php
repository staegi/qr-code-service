<?php

declare(strict_types=1);

use App\Enums\LabelLayout;
use App\Enums\LabelOutput;
use App\Support\Labels\Label;
use App\Support\Labels\LabelFormat;
use App\Support\Labels\TextLine;
use App\Support\Labels\TextPart;
use App\Support\Labels\ZplLabelWriter;

function zebraFormat(): LabelFormat
{
    return new LabelFormat('zpl-52x32-300dpi', LabelOutput::Zpl, LabelLayout::Beside, 52, 32, dotsPerMm: 12);
}

/** @param  list<TextLine>  $lines */
function zpl(array $lines, string $url = 'https://example.test/articles/create?barcode=1234567'): string
{
    return (new ZplLabelWriter)->write(zebraFormat(), [new Label($url, lines: $lines)])->content;
}

it('sets the label size in dots and prints in UTF-8', function () {
    expect(zpl([]))->toStartWith("^XA\n^CI28\n^PW624\n^LL384\n")->toEndWith("^XZ\n");
});

it('has the printer draw the code in byte mode with high error correction', function () {
    $url = 'https://example.test/a_b?c=1';

    expect(zpl([], $url))->toMatch('/\^BQN,2,\d+\^FH\^FDHM,B0028https:\/\/example\.test\/a_5Fb\?c=1\^FS/');
});

it('leaves room for the text and keeps the code large enough to scan', function () {
    preg_match('/\^FO(\d+),(\d+)\^BQN,2,(\d+)/', zpl([], 'https://test2.warehouseplus.de/articles/create?barcode=1234567'), $code);

    // 45 modules at 6 dots: 270 dots, 22.5 mm of the 52 mm, modules of half a millimetre.
    expect((int) $code[3])->toBe(6)
        ->and((int) $code[1])->toBe(24);
});

it('writes the lines beside the code and the strong part larger', function () {
    $zpl = zpl([new TextLine([new TextPart('QID: 1234'), new TextPart('567', strong: true)]), new TextLine([new TextPart('Müller')])]);

    expect($zpl)->toContain('^A0N,30,30^FH^FDQID: 1234^FS', '^A0N,45,45^FH^FD567^FS', '^FDMüller^FS');
});

it('escapes what ZPL would read as commands', function () {
    expect(zpl([new TextLine([new TextPart('a^b~c_d')])]))->toContain('^FDa_5Eb_7Ec_5Fd^FS');
});

it('cuts a line that would run off the label, counting characters', function () {
    $zpl = zpl([new TextLine([new TextPart(str_repeat('ü', 60))])]);

    preg_match('/\^FD(ü+)\.\.\.\^FS/u', $zpl, $cut);
    expect($cut)->not->toBeEmpty()
        ->and(mb_strlen($cut[1]))->toBeLessThan(60)
        ->and(mb_check_encoding($zpl, 'UTF-8'))->toBeTrue();
});

it('keeps a short line whole', function () {
    expect(zpl([new TextLine([new TextPart('PID: 42')])]))->toContain('^FDPID: 42^FS')->not->toContain('...');
});

it('refuses formats it cannot print', function () {
    $sheet = new LabelFormat('a4-45x45', LabelOutput::Pdf, LabelLayout::Square, 45, 45, 4, 6);

    (new ZplLabelWriter)->write($sheet, []);
})->throws(InvalidArgumentException::class);
