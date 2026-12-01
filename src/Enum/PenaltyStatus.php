<?php

namespace App\Enum;

enum PenaltyStatus: string
{
    case DUE = 'DUE';
    case PAID = 'PAID';
    case WAIVED = 'WAIVED';
}
