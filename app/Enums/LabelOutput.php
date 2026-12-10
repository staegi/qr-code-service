<?php

declare(strict_types=1);

namespace App\Enums;

/** What a label format produces. */
enum LabelOutput: string
{
    /** A4 sheets for an office printer. */
    case Pdf = 'pdf';

    /** Commands for a Zebra label printer, which draws the code itself. */
    case Zpl = 'zpl';
}
