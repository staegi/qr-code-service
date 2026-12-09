<?php

declare(strict_types=1);

return [

    // Users live in Keycloak. The only guard checks bearer tokens against the
    // realm's keys (staegi/laravel-keycloak-bearer, config keycloak-bearer); there
    // are no sessions, user providers or password resets in this service.
    'defaults' => [
        'guard' => 'api',
    ],

    'guards' => [
        'api' => [
            'driver' => 'keycloak-bearer',
        ],
    ],

    'providers' => [],

];
