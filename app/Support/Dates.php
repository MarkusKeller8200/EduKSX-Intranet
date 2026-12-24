<?php

namespace App\Support;

/** Datum als Text «JJJJ-MM-TT». */
final class Dates
{
    public static function isValid(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
