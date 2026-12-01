<?php

namespace App\Enum;

enum ReservationStatus: string
{
    case WAITING = 'WAITING';
    case READY = 'READY';
    case FULFILLED = 'FULFILLED';
    case CANCELLED = 'CANCELLED';
    case EXPIRED = 'EXPIRED';
}
