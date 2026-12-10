<?php

declare(strict_types=1);

namespace App\Http\Integrations\Gotenberg\Requests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Data\MultipartValue;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasMultipartBody;

/**
 * Turns one HTML page into a PDF (Gotenberg route /forms/chromium/convert/html).
 * The page sets its paper size with CSS (@page) and carries its images inline,
 * so Chromium fetches nothing.
 */
class ConvertHtmlRequest extends Request implements HasBody
{
    use HasMultipartBody;

    protected Method $method = Method::POST;

    public function __construct(public readonly string $html) {}

    public function resolveEndpoint(): string
    {
        return '/forms/chromium/convert/html';
    }

    /** @return list<MultipartValue> */
    protected function defaultBody(): array
    {
        return [
            new MultipartValue(name: 'files', value: $this->html, filename: 'index.html'),
            new MultipartValue(name: 'preferCssPageSize', value: 'true'),
            new MultipartValue(name: 'printBackground', value: 'true'),
            new MultipartValue(name: 'marginTop', value: '0'),
            new MultipartValue(name: 'marginBottom', value: '0'),
            new MultipartValue(name: 'marginLeft', value: '0'),
            new MultipartValue(name: 'marginRight', value: '0'),
        ];
    }
}
