<?php

namespace App\Support;

use Carbon\Carbon;

class IdentityNormalizer
{
    public static function identifier(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    public static function text(?string $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : preg_replace('/\s+/', ' ', $normalized);
    }

    public static function date(string $value): string
    {
        return Carbon::parse($value)->toDateString();
    }
}
