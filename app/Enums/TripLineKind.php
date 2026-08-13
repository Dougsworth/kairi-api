<?php

namespace App\Enums;

enum TripLineKind: string
{
    case Flight = 'flight';
    case Vendor = 'vendor';
    case Note = 'note';
}
