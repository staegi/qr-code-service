<?php

declare(strict_types=1);

// Additions to Laravel's English messages for this API.
return [
    'prohibited' => 'The :attribute field does not exist in this format.',

    'custom' => [
        'url' => [
            'host_not_allowed' => 'QR codes are only drawn for links to the allowed hosts.',
        ],
        'line' => [
            'too_long' => 'A line may have at most :max characters.',
        ],
    ],
];
