<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use IntlDateFormatter;

class JalaliDate
{
    public static function format(string $timestamp): string
    {
        $locale = app()->getLocale() === 'fa' ? 'fa_IR@calendar=persian' : 'en_US@calendar=persian';
        $formatter = new IntlDateFormatter($locale, IntlDateFormatter::NONE, IntlDateFormatter::NONE,
            'Asia/Tehran', IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd HH:mm');

        return $formatter->format(Carbon::parse($timestamp, 'UTC'));
    }
}
