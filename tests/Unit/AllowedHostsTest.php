<?php

declare(strict_types=1);

use App\Support\AllowedHosts;

it('allows only links to the configured hosts', function (string $url, bool $allowed) {
    expect((new AllowedHosts(['example.test', 'localhost']))->allows($url))->toBe($allowed);
})->with([
    'own host' => ['https://example.test/t/01j00000000000000000000001', true],
    'any case' => ['https://EXAMPLE.test/t/1', true],
    'local port' => ['http://localhost:5183/t/1', true],
    'other host' => ['https://evil.test/t/1', false],
    'sub domain' => ['https://evil.example.test/t/1', false],
    'host as path' => ['https://evil.test/example.test', false],
    'user info trick' => ['https://example.test@evil.test/', false],
    'no host' => ['example.test/t/1', false],
]);

it('allows every subdomain of a wildcard entry but not the domain itself', function (string $url, bool $allowed) {
    expect((new AllowedHosts(['*.tenants.test']))->allows($url))->toBe($allowed);
})->with([
    'subdomain' => ['https://lager.tenants.test/articles/create?barcode=1', true],
    'deeper subdomain' => ['https://admin.lager.tenants.test/', true],
    'any case' => ['https://LAGER.Tenants.test/', true],
    'the domain itself' => ['https://tenants.test/', false],
    'look-alike domain' => ['https://eviltenants.test/', false],
    'domain as subdomain elsewhere' => ['https://tenants.test.evil.test/', false],
    'user info trick' => ['https://lager.tenants.test@evil.test/', false],
]);

it('takes a bare wildcard for nothing', function () {
    expect((new AllowedHosts(['*.']))->allows('https://anything.test/'))->toBeFalse();
});

it('allows nothing without configured hosts', function () {
    expect((new AllowedHosts([]))->allows('https://example.test/'))->toBeFalse();
});
