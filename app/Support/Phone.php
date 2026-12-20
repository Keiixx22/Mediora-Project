<?php

namespace App\Support;

use Illuminate\Http\Request;

class Phone
{
    public const PATTERN = '/^62[0-9]{8,13}$/';

    public const RULE = 'regex:'.self::PATTERN;

    public static function normalizeInput(Request $request): void
    {
        if ($request->filled('phone') && is_string($request->input('phone'))) {
            $request->merge(['phone' => self::normalize($request->input('phone'))]);
        }
    }

    /**
     * Normalise an Indonesian phone number to the "62xxxxxxxxxx" format
     * so 0812…, +62 812… and 62812… are all treated as the same number.
     */
    public static function normalize(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw);

        if (str_starts_with($digits, '620')) {      // "+62 0812…" typo
            return '62'.substr($digits, 3);
        }
        if (str_starts_with($digits, '62')) {
            return $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits; // will fail validation
    }
}
