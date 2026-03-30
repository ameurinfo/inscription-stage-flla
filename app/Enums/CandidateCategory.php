<?php

namespace App\Enums;

enum CandidateCategory: string
{
    case Professors = 'professors';
    case Assistants = 'assistants';
    case Admins = 'admins';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
