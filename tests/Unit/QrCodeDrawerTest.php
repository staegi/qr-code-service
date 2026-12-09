<?php

declare(strict_types=1);

use App\Enums\QrCodeFormat;
use App\Support\QrCodeDrawer;

const LINK = 'https://example.test/t/01j00000000000000000000001';

it('draws a PNG with exactly the requested edge length', function (int $size) {
    $image = (new QrCodeDrawer)->draw(LINK, QrCodeFormat::Png, $size);

    $dimensions = getimagesizefromstring($image->content);
    expect($image->mimeType)->toBe('image/png')
        ->and($image->fileExtension)->toBe('png')
        ->and([$dimensions[0] ?? null, $dimensions[1] ?? null])->toBe([$size, $size]);
})->with([QrCodeDrawer::MIN_SIZE, QrCodeDrawer::DEFAULT_SIZE]);

it('draws an SVG in black by default', function () {
    $image = (new QrCodeDrawer)->draw(LINK, QrCodeFormat::Svg, QrCodeDrawer::DEFAULT_SIZE);

    expect($image->mimeType)->toBe('image/svg+xml')
        ->and($image->content)->toContain('<svg', '#000000', 'width="'.QrCodeDrawer::DEFAULT_SIZE.'"');
});

it('draws in the colour of the brand', function () {
    expect((new QrCodeDrawer('#111111'))->draw(LINK, QrCodeFormat::Svg, 256)->content)->toContain('#111111');
});

it('refuses a colour it cannot read', function (string $colour) {
    expect(fn () => new QrCodeDrawer($colour))->toThrow(InvalidArgumentException::class);
})->with(['name' => 'black', 'short form' => '#111', 'without hash' => '111111']);

it('draws the same image for the same link and a different one for another', function () {
    $drawer = new QrCodeDrawer;

    expect($drawer->draw(LINK, QrCodeFormat::Svg, 256)->content)
        ->toBe($drawer->draw(LINK, QrCodeFormat::Svg, 256)->content)
        ->not->toBe($drawer->draw(LINK.'2', QrCodeFormat::Svg, 256)->content);
});
