<?php

namespace App;

enum StatusType: string
{
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
}
