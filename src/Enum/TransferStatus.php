<?php

namespace App\Enum;

enum TransferStatus: string
{
    case REQUESTED = 'REQUESTED';
    case IN_TRANSIT = 'IN_TRANSIT';
    case RECEIVED = 'RECEIVED';
}
