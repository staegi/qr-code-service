<?php

declare(strict_types=1);

// German messages for the rules this API uses. Rules not listed here fall back
// to English.
return [
    'between' => [
        'numeric' => ':Attribute muss zwischen :min und :max liegen.',
    ],
    'array' => 'Hier sind nur die beschriebenen Felder erlaubt.',
    'boolean' => ':Attribute muss ja oder nein sein.',
    'enum' => 'Ungültige Auswahl.',
    'in' => 'Ungültige Auswahl.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'list' => ':Attribute muss eine Liste sein.',
    'max' => [
        'array' => ':Attribute darf höchstens :max Einträge haben.',
        'string' => ':Attribute darf höchstens :max Zeichen lang sein.',
    ],
    'min' => [
        'array' => ':Attribute braucht mindestens :min Eintrag.',
    ],
    'prohibited' => ':Attribute gibt es in diesem Format nicht.',
    'required' => 'Bitte :attribute angeben.',
    'string' => ':Attribute muss Text sein.',
    'url' => 'Das ist kein vollständiger Link.',

    'custom' => [
        'url' => [
            'host_not_allowed' => 'QR-Codes gibt es nur für Links auf freigegebene Adressen.',
        ],
        'line' => [
            'too_long' => 'Eine Zeile darf höchstens :max Zeichen lang sein.',
        ],
    ],

    'attributes' => [
        'url' => 'Link',
        'format' => 'Format',
        'size' => 'Größe',
        'skip' => 'Anzahl belegter Plätze',
        'labels' => 'Etiketten',
        'labels.*.url' => 'Link',
        'labels.*.top' => 'Zeile oben',
        'labels.*.bottom' => 'Zeilen unten',
        'labels.*.edge' => 'Zeile am Rand',
        'labels.*.lines' => 'Zeilen',
    ],
];
