<?php

declare(strict_types=1);

namespace App\Http\Integrations\Gotenberg;

use RuntimeException;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * Talks to Gotenberg, which turns HTML into PDF with Chromium. It has no login
 * of its own and is only reachable inside the operator's network.
 */
class GotenbergConnector extends Connector
{
    use AlwaysThrowOnErrors;
    use HasTimeout;

    /** 500 labels make about 21 pages, which takes Chromium a few seconds. */
    protected int $requestTimeout = 60;

    public function __construct(private readonly string $baseUrl) {}

    /** Checked on sending, so ZPL labels work without Gotenberg. */
    public function resolveBaseUrl(): string
    {
        if ($this->baseUrl === '') {
            throw new RuntimeException('GOTENBERG_URL is not set, so no PDF labels can be made.');
        }

        return $this->baseUrl;
    }
}
