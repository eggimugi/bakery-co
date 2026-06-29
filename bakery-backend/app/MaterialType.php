<?php

namespace App;

enum MaterialType: string
{
    case POWDER = 'powder';
    case LIQUID = 'liquid';
    case SOLID = 'solid';

    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
}
