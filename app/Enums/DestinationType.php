<?php

namespace App\Enums;

enum DestinationType: string
{
    case General = 'general';
    case Anglo = 'anglo';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
