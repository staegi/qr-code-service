<?php

declare(strict_types=1);

return [

    // Gotenberg turns the HTML of A4 sheets into a PDF, e.g. http://gotenberg:3000.
    // Without it, ZPL labels still work and PDF labels fail.
    'gotenberg_url' => (string) env('GOTENBERG_URL', ''),

    // The formats every frontend offers, in this order. All measures in millimetres.
    // PDF formats are A4 sheets: a grid of columns x rows, centred horizontally,
    // `top` from the upper edge. ZPL formats are one label of a thermal transfer
    // printer with `dots_per_mm` (300 dpi = 12).
    'formats' => [
        // The labels Warehouse+ already uses: 4 x 6, each framed.
        'a4-45x45' => [
            'output' => 'pdf', 'layout' => 'square', 'width' => 45, 'height' => 45,
            'columns' => 4, 'rows' => 6, 'gap_x' => 2, 'gap_y' => 2, 'top' => 11.4, 'framed' => true,
        ],
        // Common pre-cut address labels, 3 x 7.
        'a4-63.5x38.1' => [
            'output' => 'pdf', 'layout' => 'beside', 'width' => 63.5, 'height' => 38.1,
            'columns' => 3, 'rows' => 7, 'gap_x' => 2.5, 'gap_y' => 0, 'top' => 15.15, 'framed' => false,
        ],
        // Small pre-cut labels, 5 x 13.
        'a4-38x21.2' => [
            'output' => 'pdf', 'layout' => 'beside', 'width' => 38, 'height' => 21.2,
            'columns' => 5, 'rows' => 13, 'gap_x' => 2.5, 'gap_y' => 0, 'top' => 10.7, 'framed' => false,
        ],
        // Zebra ZD411t, 300 dpi, removable film labels of 52 x 32 mm.
        'zpl-52x32-300dpi' => [
            'output' => 'zpl', 'layout' => 'beside', 'width' => 52, 'height' => 32, 'dots_per_mm' => 12,
        ],
    ],

];
