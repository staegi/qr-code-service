<?php

declare(strict_types=1);

namespace App\Support;

use Closure;

/** Validation of a link that may become a QR code, the same for images and labels. */
final readonly class LinkRules
{
    public const MAX_LENGTH = 500;

    public function __construct(private AllowedHosts $allowedHosts) {}

    /** @return list<mixed> */
    public function rules(): array
    {
        return ['bail', 'required', 'string', 'max:'.self::MAX_LENGTH, 'url:'.implode(',', $this->schemes()), $this->allowedHost(...)];
    }

    /**
     * http only outside production, where links point to local ports.
     *
     * @return list<string>
     */
    private function schemes(): array
    {
        return app()->isProduction() ? ['https'] : ['https', 'http'];
    }

    private function allowedHost(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->allowedHosts->allows($value)) {
            $fail('validation.custom.url.host_not_allowed')->translate();
        }
    }
}
