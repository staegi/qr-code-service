<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Integrations\Gotenberg\GotenbergConnector;
use App\Support\AllowedHosts;
use App\Support\Labels\LabelFormats;
use App\Support\QrCodeDrawer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use OpenApi\Attributes as OA;
use Staegi\KeycloakBearer\KeycloakUser;

#[OA\Info(
    version: 'dev',
    title: 'QR Code Service',
    description: 'Draws QR codes for links to the allowed hosts, as SVG or PNG, and labels with them as PDF or ZPL. Knows nothing about what the links lead to.',
)]
// Relative URL first, so "Try it out" stays same-origin and triggers no CORS.
#[OA\Server(url: '/', description: 'This host')]
#[OA\Server(url: 'http://localhost:8800', description: 'Local gateway')]
#[OA\SecurityScheme(
    securityScheme: 'keycloak',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Keycloak access token of the configured realm (KEYCLOAK_ISSUER) with the configured audience (KEYCLOAK_AUDIENCE).',
)]
#[OA\Tag(name: 'QR codes', description: 'Images for links.')]
#[OA\Tag(name: 'Labels', description: 'QR codes with text, as A4 sheets or for a Zebra printer.')]
#[OA\Schema(
    schema: 'Problem',
    description: 'RFC 9457 Problem Details (Content-Type: application/problem+json). Validation failures (422) add the `errors` member.',
    required: ['type', 'title', 'status'],
    properties: [
        new OA\Property(property: 'type', type: 'string', format: 'uri', example: 'https://api.example.com/problems/validation-error'),
        new OA\Property(property: 'title', type: 'string', example: 'Validation Error'),
        new OA\Property(property: 'status', type: 'integer', example: 422),
        new OA\Property(property: 'detail', type: 'string', nullable: true),
        new OA\Property(
            property: 'errors',
            type: 'object',
            nullable: true,
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
            example: ['url' => ['QR codes are only drawn for links to the allowed hosts.']],
        ),
    ],
)]
class AppServiceProvider extends ServiceProvider
{
    /** Calls per minute and user, for the frontends; a call with many labels counts once. */
    private const QR_CODES_PER_MINUTE = 120;

    public function register(): void
    {
        $this->app->singleton(AllowedHosts::class, fn (): AllowedHosts => new AllowedHosts(
            array_values(array_filter(Config::array('qr_codes.allowed_hosts'), is_string(...))),
        ));
        $this->app->singleton(QrCodeDrawer::class, fn (): QrCodeDrawer => new QrCodeDrawer(Config::string('qr_codes.foreground')));
        $this->app->singleton(LabelFormats::class, fn (): LabelFormats => LabelFormats::fromConfig(Config::array('labels.formats')));
        $this->app->bind(GotenbergConnector::class, fn (): GotenbergConnector => new GotenbergConnector(Config::string('labels.gotenberg_url')));
    }

    public function boot(): void
    {
        // Set by the operator's gateway on its internal port only, e.g. for a service
        // that draws print sheets of many codes with one account. A FastCGI parameter
        // and not a header, so clients cannot send it: theirs arrive with the prefix HTTP_.
        $internalCall = Config::string('qr_codes.internal_call_parameter');

        RateLimiter::for('qr-codes', fn (Request $request): Limit => $internalCall !== '' && $request->server($internalCall) === '1'
            ? Limit::none()
            : Limit::perMinute(self::QR_CODES_PER_MINUTE)->by(KeycloakUser::of($request)->id));
    }
}
