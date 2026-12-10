<?php

declare(strict_types=1);

namespace App\Enums;

/** Where the text of a label goes. */
enum LabelLayout: string
{
    /** Code in the middle, a line above, up to two below and one along the left edge. */
    case Square = 'square';

    /** Code on the left, up to three lines to its right. */
    case Beside = 'beside';
}
