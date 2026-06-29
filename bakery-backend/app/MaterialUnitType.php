<?php

namespace App;

enum MaterialUnitType: string
{
    case GRAM = 'gram';
    case KG = 'kg';
    case ML = 'ml';
    case LITER = 'liter';
    case PCS = 'pcs';
    case ITEM = 'item';

    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
}
