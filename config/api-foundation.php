<?php

declare(strict_types=1);

return [

    // Base of the "type" URIs in problem responses; defaults to APP_URL/problems.
    'problem_base_uri' => env('API_PROBLEM_BASE_URI'),

    // Languages the API answers in (Accept-Language); the first is the default.
    // Each needs its files in lang/<code>/.
    'locales' => ['de', 'en'],

];
