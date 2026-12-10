<?php

declare(strict_types=1);

use App\Http\Integrations\Gotenberg\Requests\ConvertHtmlRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

const LABEL_LINK = 'https://example.test/articles/create?barcode=1234567';

/** Gotenberg answers with a PDF; returns the mock to look at what it was sent. */
function fakeGotenberg(?MockResponse $response = null): MockClient
{
    MockClient::destroyGlobal();

    return MockClient::global([ConvertHtmlRequest::class => $response ?? MockResponse::make('%PDF-1.7 labels')]);
}

/** The HTML Gotenberg was asked to turn into a PDF. */
function sentHtml(MockClient $gotenberg): string
{
    $request = $gotenberg->getLastPendingRequest()?->getRequest();
    expect($request)->toBeInstanceOf(ConvertHtmlRequest::class);

    return $request instanceof ConvertHtmlRequest ? $request->html : '';
}

/** @return array<string, mixed> one label as the admin sends it for the 45 mm sheet */
function squareLabel(array $overrides = []): array
{
    return [
        'url' => LABEL_LINK,
        'top' => [['text' => 'QID: 1234'], ['text' => '567', 'strong' => true]],
        'bottom' => [[['text' => 'Müller & Söhne GmbH']]],
        'edge' => [['text' => 'PID: 42']],
        ...$overrides,
    ];
}

/** @return array<string, mixed> one label for the formats with the text beside the code */
function besideLabel(array $overrides = []): array
{
    return [
        'url' => LABEL_LINK,
        'lines' => [
            [['text' => 'QID: 1234'], ['text' => '567', 'strong' => true]],
            [['text' => 'PID: 42']],
            [['text' => 'Müller & Söhne GmbH']],
        ],
        ...$overrides,
    ];
}

beforeEach(fn () => asFrontend());

afterEach(fn () => MockClient::destroyGlobal());

it('lists the formats of the configuration in its order', function () {
    $this->getJson('/api/v1/label-formats')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'a4-45x45', 'output' => 'pdf', 'layout' => 'square', 'width_mm' => 45, 'height_mm' => 45, 'per_page' => 24],
            ['id' => 'a4-63.5x38.1', 'output' => 'pdf', 'layout' => 'beside', 'width_mm' => 63.5, 'height_mm' => 38.1, 'per_page' => 21],
            ['id' => 'a4-38x21.2', 'output' => 'pdf', 'layout' => 'beside', 'width_mm' => 38, 'height_mm' => 21.2, 'per_page' => 65],
            ['id' => 'zpl-52x32-300dpi', 'output' => 'zpl', 'layout' => 'beside', 'width_mm' => 52, 'height_mm' => 32, 'per_page' => 1],
        ]]);
});

it('answers ZPL for a Zebra printer, one label after the other', function () {
    $response = $this->postJson('/api/v1/labels', ['format' => 'zpl-52x32-300dpi', 'labels' => [besideLabel(), besideLabel()]])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8');

    $zpl = (string) $response->getContent();
    expect(substr_count($zpl, '^XA'))->toBe(2)
        ->and(substr_count($zpl, '^XZ'))->toBe(2)
        ->and($zpl)->toContain('^CI28', '^FDQID: 1234^FS', '^FDMüller & Söhne...^FS')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('lays out the 45 mm sheet like the labels in use and has Gotenberg print it', function () {
    $gotenberg = fakeGotenberg();

    $response = $this->postJson('/api/v1/labels', ['format' => 'a4-45x45', 'labels' => [squareLabel()]])
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->getContent())->toBe('%PDF-1.7 labels');
    $html = sentHtml($gotenberg);
    expect($html)
        ->toContain('grid-template-columns: repeat(4, 45mm)', 'class="label framed square"')
        ->toContain('<span class="">QID: 1234</span><span class="strong">567</span>')
        ->toContain('<span class="">PID: 42</span>', 'Müller &amp; Söhne GmbH')
        ->toContain('src="data:image/svg+xml;base64,')
        ->and(substr_count($html, 'class="page"'))->toBe(1);
});

it('starts a half-used sheet after the places already used', function () {
    $gotenberg = fakeGotenberg();

    $this->postJson('/api/v1/labels', ['format' => 'a4-45x45', 'skip' => 23, 'labels' => [squareLabel(), squareLabel()]])->assertOk();

    $html = sentHtml($gotenberg);
    expect(substr_count($html, 'class="page"'))->toBe(2)
        ->and(substr_count($html, '<div class="label"></div>'))->toBe(23)
        ->and(substr_count($html, 'class="label framed square"'))->toBe(2);
});

it('puts the text beside the code on the other sheets', function () {
    $gotenberg = fakeGotenberg();

    $this->postJson('/api/v1/labels', ['format' => 'a4-38x21.2', 'labels' => [besideLabel()]])->assertOk();

    expect(sentHtml($gotenberg))
        ->toContain('grid-template-columns: repeat(5, 38mm)', 'class="label beside"', 'font-size: 2.2mm')
        ->not->toContain('framed square');
});

it('prints text as text, never as markup', function () {
    $gotenberg = fakeGotenberg();

    $this->postJson('/api/v1/labels', ['format' => 'a4-63.5x38.1', 'labels' => [besideLabel(['lines' => [[['text' => '<img src=x onerror=alert(1)>']]]])]])->assertOk();

    expect(sentHtml($gotenberg))->toContain('&lt;img src=x onerror=alert(1)&gt;')->not->toContain('<img src=x');
});

it('answers a failing Gotenberg as a server error without its details', function () {
    config(['app.debug' => false]);
    fakeGotenberg(MockResponse::make('chromium crashed', 503));

    $this->postJson('/api/v1/labels', ['format' => 'a4-45x45', 'labels' => [squareLabel()]])
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonMissing(['chromium crashed']);
});

it('names the label whose field is wrong', function (array $body, string $field) {
    $this->postJson('/api/v1/labels', $body)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors([$field], 'errors');
})->with([
    'foreign host in the fourth label' => [['format' => 'zpl-52x32-300dpi', 'labels' => [besideLabel(), besideLabel(), besideLabel(), besideLabel(['url' => 'https://evil.test/x'])]], 'labels.3.url'],
    'unknown format' => [['format' => 'a4-99x99', 'labels' => [besideLabel()]], 'format'],
    'no labels' => [['format' => 'a4-45x45', 'labels' => []], 'labels'],
    'lines on a square label' => [['format' => 'a4-45x45', 'labels' => [squareLabel(['lines' => [[['text' => 'x']]]])]], 'labels.0.lines'],
    'edge beside the code' => [['format' => 'a4-63.5x38.1', 'labels' => [besideLabel(['edge' => [['text' => 'x']]])]], 'labels.0.edge'],
    'three lines below the code' => [['format' => 'a4-45x45', 'labels' => [squareLabel(['bottom' => [[['text' => 'a']], [['text' => 'b']], [['text' => 'c']]]])]], 'labels.0.bottom'],
    'four lines beside the code' => [['format' => 'zpl-52x32-300dpi', 'labels' => [besideLabel(['lines' => [[['text' => 'a']], [['text' => 'b']], [['text' => 'c']], [['text' => 'd']]]])]], 'labels.0.lines'],
    'a line of 61 characters' => [['format' => 'zpl-52x32-300dpi', 'labels' => [besideLabel(['lines' => [[['text' => str_repeat('a', 31)], ['text' => str_repeat('b', 30)]]]])]], 'labels.0.lines.0'],
    'an unknown field' => [['format' => 'a4-45x45', 'labels' => [squareLabel(['colour' => 'red'])]], 'labels.0'],
    'a part without text' => [['format' => 'a4-45x45', 'labels' => [squareLabel(['top' => [['strong' => true]]])]], 'labels.0.top.0.text'],
    'skip on a label printer' => [['format' => 'zpl-52x32-300dpi', 'skip' => 1, 'labels' => [besideLabel()]], 'skip'],
    'skip of a whole sheet' => [['format' => 'a4-45x45', 'skip' => 24, 'labels' => [squareLabel()]], 'skip'],
]);

it('counts characters, not bytes, so 60 umlauts fit a line', function () {
    $this->postJson('/api/v1/labels', ['format' => 'zpl-52x32-300dpi', 'labels' => [besideLabel(['lines' => [[['text' => str_repeat('ü', 60)]]]])]])
        ->assertOk();
});

it('takes at most 500 labels a call', function () {
    $this->postJson('/api/v1/labels', ['format' => 'zpl-52x32-300dpi', 'labels' => array_fill(0, 501, besideLabel())])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['labels'], 'errors');
});

it('counts a call with 500 labels once against the rate limit', function () {
    $response = $this->postJson('/api/v1/labels', ['format' => 'zpl-52x32-300dpi', 'labels' => array_fill(0, 500, besideLabel())])->assertOk();

    expect($response->headers->get('X-RateLimit-Remaining'))->toBe('119');
});

it('prints labels only for callers with a token', function () {
    $this->app['auth']->forgetGuards();

    $this->withToken('invalid')->postJson('/api/v1/labels', ['format' => 'a4-45x45', 'labels' => [squareLabel()]])->assertUnauthorized();
    $this->withToken('invalid')->getJson('/api/v1/label-formats')->assertUnauthorized();
});
