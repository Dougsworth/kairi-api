<?php

namespace App\Enums;

enum VendorType: string
{
    case Guide = 'guide';
    case Food = 'food';
    case Stay = 'stay';
    case Transport = 'transport';
    case Attraction = 'attraction';
    case Craft = 'craft';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
