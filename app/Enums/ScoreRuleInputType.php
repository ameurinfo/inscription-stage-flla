<?php

namespace App\Enums;

enum ScoreRuleInputType: string
{
    case Number = 'number';
    case Select = 'select';
    case Boolean = 'boolean';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
