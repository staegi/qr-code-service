<?php

declare(strict_types=1);

use App\Enums\LabelLayout;
use App\Enums\LabelOutput;
use App\Support\Labels\LabelFormats;

it('reads the formats of the configuration', function () {
    $formats = LabelFormats::fromConfig([
        'sheet' => ['output' => 'pdf', 'layout' => 'square', 'width' => 45, 'height' => 45, 'columns' => 4, 'rows' => 6, 'framed' => true],
        'zebra' => ['output' => 'zpl', 'layout' => 'beside', 'width' => 52, 'height' => 32, 'dots_per_mm' => 12],
    ]);

    expect($formats->ids())->toBe(['sheet', 'zebra'])
        ->and($formats->find('sheet')?->perPage())->toBe(24)
        ->and($formats->find('sheet')?->layout)->toBe(LabelLayout::Square)
        ->and($formats->find('zebra')?->output)->toBe(LabelOutput::Zpl)
        ->and($formats->find('zebra')?->perPage())->toBe(1)
        ->and($formats->find('other'))->toBeNull();
});

it('fails early on a broken format', function (array $settings) {
    LabelFormats::fromConfig(['broken' => $settings]);
})->throws(InvalidArgumentException::class)->with([
    'unknown output' => [['output' => 'png', 'layout' => 'square', 'width' => 45, 'height' => 45]],
    'no size' => [['output' => 'pdf', 'layout' => 'square']],
    'size as text' => [['output' => 'pdf', 'layout' => 'square', 'width' => '45', 'height' => 45]],
    'no columns' => [['output' => 'pdf', 'layout' => 'square', 'width' => 45, 'height' => 45, 'columns' => 0]],
    'ZPL without resolution' => [['output' => 'zpl', 'layout' => 'beside', 'width' => 52, 'height' => 32]],
]);

it('accepts the shipped configuration', function () {
    expect(LabelFormats::fromConfig(config('labels.formats'))->ids())
        ->toBe(['a4-45x45', 'a4-63.5x38.1', 'a4-38x21.2', 'zpl-52x32-300dpi']);
});
