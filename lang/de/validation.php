<?php

declare(strict_types=1);

// German messages for the rules this API uses. Rules not listed here fall back
// to English.
return [
    'between' => [
        'numeric' => ':Attribute muss zwischen :min und :max liegen.',
    ],
    'boolean' => ':Attribute muss ja oder nein sein.',
    'enum' => 'Ungültige Auswahl.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'max' => [
        'string' => ':Attribute darf höchstens :max Zeichen lang sein.',
    ],
    'required' => 'Bitte :attribute angeben.',
    'string' => ':Attribute muss Text sein.',
    'url' => 'Das ist kein vollständiger Link.',

    'custom' => [
        'url' => [
            'host_not_allowed' => 'QR-Codes gibt es nur für Links auf freigegebene Adressen.',
        ],
    ],

    'attributes' => [
        'url' => 'Link',
        'format' => 'Format',
        'size' => 'Größe',
    ],
];
