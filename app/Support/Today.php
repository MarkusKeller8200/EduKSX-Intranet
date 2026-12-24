<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** «Heute» in der Zeitzone der Schule. */
final class Today
{
    public const ZONE = 'Europe/Zurich';

    public static function date(): string
    {
        return Carbon::now(self::ZONE)->toDateString();
    }
}
