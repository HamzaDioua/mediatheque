<?php

namespace App\Enum;

enum CopyStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case ON_LOAN = 'ON_LOAN';
    case ON_HOLD = 'ON_HOLD';
    case IN_TRANSIT = 'IN_TRANSIT';
    case LOST = 'LOST';
    case DAMAGED = 'DAMAGED';
    case WITHDRAWN = 'WITHDRAWN';
}
