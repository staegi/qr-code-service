<?php

declare(strict_types=1);

$list = fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

return [

    // Hosts whose links may become QR codes, e.g. the domain of the table links.
    // "*.example.com" allows every subdomain of example.com. Anything else is
    // refused, so the service is no QR generator for everyone.
    'allowed_hosts' => $list((string) env('QR_ALLOWED_HOSTS', '')),

    // Colour of the modules as #rrggbb, black by default. Quote it in .env:
    // unquoted, "#" starts a comment and the value arrives empty.
    'foreground' => (string) env('QR_FOREGROUND') ?: '#000000',

    // FastCGI parameter that the operator's gateway sets on calls between its own
    // services, which then pass the rate limit. Empty: no call is exempt.
    'internal_call_parameter' => (string) env('QR_INTERNAL_CALL_PARAMETER', ''),

];
