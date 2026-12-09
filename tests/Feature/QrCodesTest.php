<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Support\QrCodeDrawer;

const TABLE_LINK = 'https://example.test/t/01j00000000000000000000001';

function qrUrl(array $query = []): string
{
    return '/api/v1/qr-codes?'.http_build_query(['url' => TABLE_LINK, ...$query]);
}

beforeEach(fn () => asFrontend());

it('answers an SVG by default that browsers may keep a day', function () {
    $response = $this->get(qrUrl())->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    expect($response->headers->get('Cache-Control'))->toContain('private', 'max-age=86400')
        ->and($response->headers->has('Content-Disposition'))->toBeFalse()
        ->and($response->getContent())->toContain('width="'.QrCodeDrawer::DEFAULT_SIZE.'"');
});

it('answers a PNG in the requested size', function () {
    $response = $this->get(qrUrl(['format' => 'png', 'size' => 256]))->assertOk()->assertHeader('Content-Type', 'image/png');

    expect(getimagesizefromstring((string) $response->getContent())[0] ?? null)->toBe(256);
});

it('names the download after the last part of the link', function (string $url, string $fileName) {
    $this->get(qrUrl(['url' => $url, 'format' => 'png', 'download' => 1]))
        ->assertOk()
        ->assertHeader('Content-Disposition', "attachment; filename=\"{$fileName}\"");
})->with([
    'table link' => [TABLE_LINK, 'qr-01j00000000000000000000001.png'],
    'trailing slash' => ['https://example.test/caffe-maura/', 'qr-caffe-maura.png'],
    'no path' => ['https://example.test', 'qr-link.png'],
]);

it('refuses links to foreign hosts and invalid parameters', function (array $query, string $error) {
    $this->getJson(qrUrl($query))->assertUnprocessable()->assertJsonValidationErrors([$error]);
})->with([
    'foreign host' => [['url' => 'https://evil.test/t/1'], 'url'],
    'no url' => [['url' => ''], 'url'],
    'not a url' => [['url' => 'example.test/t/1'], 'url'],
    'other scheme' => [['url' => 'ftp://example.test/t/1'], 'url'],
    'too long' => [['url' => 'https://example.test/'.str_repeat('a', 500)], 'url'],
    'unknown format' => [['format' => 'gif'], 'format'],
    'too small' => [['size' => QrCodeDrawer::MIN_SIZE - 1], 'size'],
    'too large' => [['size' => QrCodeDrawer::MAX_SIZE + 1], 'size'],
]);

it('explains a foreign host in the guest\'s language', function () {
    $this->getJson(qrUrl(['url' => 'https://evil.test/']), ['Accept-Language' => 'de'])
        ->assertJsonPath('errors.url.0', 'QR-Codes gibt es nur für Links auf freigegebene Adressen.');
});

it('accepts only https in production', function () {
    $this->app['env'] = 'production';

    $this->getJson(qrUrl(['url' => 'http://example.test/t/1']))->assertUnprocessable()->assertJsonValidationErrors(['url']);
    $this->get(qrUrl())->assertOk();
});

it('needs a login', function () {
    $this->app['auth']->forgetGuards();

    $this->withToken('invalid')->getJson(qrUrl())->assertUnauthorized();
});

it('limits each user to 120 codes a minute', function () {
    for ($i = 0; $i < 120; $i++) {
        $this->get(qrUrl(['size' => QrCodeDrawer::MIN_SIZE]))->assertOk();
    }
    $this->get(qrUrl())->assertTooManyRequests();

    asFrontend('user-2');
    $this->get(qrUrl())->assertOk();
});

it('does not limit calls between the services', function () {
    $this->withServerVariables(['GATEWAY_INTERNAL_CALL' => '1']);

    for ($i = 0; $i <= 120; $i++) {
        $this->get(qrUrl(['size' => QrCodeDrawer::MIN_SIZE]))->assertOk();
    }
});

it('does not believe a header that poses as such a call', function () {
    for ($i = 0; $i < 120; $i++) {
        $this->get(qrUrl(['size' => QrCodeDrawer::MIN_SIZE]))->assertOk();
    }

    $this->get(qrUrl(), ['Gateway-Internal-Call' => '1'])->assertTooManyRequests();
});

it('still asks calls between the services for a token', function () {
    auth()->forgetGuards();

    $this->withServerVariables(['GATEWAY_INTERNAL_CALL' => '1'])->withToken('invalid')->getJson(qrUrl())->assertUnauthorized();
});

it('draws links to subdomains of an allowed domain', function () {
    $this->get(qrUrl(['url' => 'https://admin.lager.tenants.test/articles/create?barcode=5005']))->assertOk();
    $this->getJson(qrUrl(['url' => 'https://tenants.test/']))->assertUnprocessable()->assertJsonValidationErrors(['url']);
});

it('limits every call when no internal call parameter is configured', function () {
    config(['qr_codes.internal_call_parameter' => '']);
    $this->app->make(AppServiceProvider::class, ['app' => $this->app])->boot();
    $this->withServerVariables(['GATEWAY_INTERNAL_CALL' => '1']);

    for ($i = 0; $i < 120; $i++) {
        $this->get(qrUrl(['size' => QrCodeDrawer::MIN_SIZE]))->assertOk();
    }
    $this->get(qrUrl())->assertTooManyRequests();
});

it('lets browsers of the configured origins call it', function () {
    $this->call('OPTIONS', qrUrl(), server: [
        'HTTP_ORIGIN' => 'https://lager.tenants.test',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
    ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://lager.tenants.test');

    $foreign = $this->call('OPTIONS', qrUrl(), server: [
        'HTTP_ORIGIN' => 'https://evil.test',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);
    expect($foreign->headers->has('Access-Control-Allow-Origin'))->toBeFalse();
});

it('answers an unexpected failure as a problem without its message', function () {
    config(['app.debug' => false]);
    app()->bind(QrCodeDrawer::class, fn () => throw new RuntimeException('secret detail of the failure'));

    $response = $this->getJson(qrUrl());

    $response->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['title' => 'Internal Server Error', 'status' => 500]);
    expect($response->getContent())->not->toContain('secret detail');
});
