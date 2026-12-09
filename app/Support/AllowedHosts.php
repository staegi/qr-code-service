<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The hosts whose links may become QR codes (config qr_codes.allowed_hosts).
 * An entry "*.example.com" allows every subdomain of example.com, but not
 * example.com itself: one service may draw for many installations that live
 * on subdomains of the same domain.
 */
final readonly class AllowedHosts
{
    private const WILDCARD = '*.';

    /** @param  list<string>  $hosts */
    public function __construct(private array $hosts) {}

    public function allows(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return false;
        }
        $host = strtolower($host);

        foreach ($this->hosts as $allowed) {
            if ($this->matches($host, strtolower($allowed))) {
                return true;
            }
        }

        return false;
    }

    private function matches(string $host, string $allowed): bool
    {
        if (! str_starts_with($allowed, self::WILDCARD)) {
            return $host === $allowed;
        }

        $domain = substr($allowed, strlen(self::WILDCARD));

        // A wildcard needs a domain of its own, "*." alone would allow everything.
        return $domain !== '' && str_ends_with($host, '.'.$domain);
    }
}
