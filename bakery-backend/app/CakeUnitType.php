<?php

namespace App;

enum CakeUnitType: string
{
    case TRAY = 'tray';
    case PIECE = 'piece';

    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
}
