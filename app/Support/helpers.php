<?php

/*
| Small Bangla helpers used across views.
*/

if (! function_exists('bn')) {
    /** Convert ASCII digits to Bangla digits. */
    function bn(mixed $value): string
    {
        return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('en_digits')) {
    /** Convert Bangla digits to ASCII digits. */
    function en_digits(mixed $value): string
    {
        return strtr((string) $value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }
}

if (! function_exists('bn_money')) {
    /** 2376 -> "২,৩৭৬" */
    function bn_money(int|float|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return bn(number_format((float) $amount, fmod((float) $amount, 1) ? 2 : 0));
    }
}

if (! function_exists('bn_km')) {
    /** 153.25 -> "১৫৩.২৫", 68.0 -> "৬৮" */
    function bn_km(int|float|null $km): string
    {
        if ($km === null) {
            return '—';
        }

        return bn(rtrim(rtrim(number_format((float) $km, 2, '.', ''), '0'), '.'));
    }
}

if (! function_exists('bn_time')) {
    /** "20:15:00" -> "রাত ৮:১৫" */
    function bn_time(?string $time): string
    {
        if (! $time) {
            return '—';
        }
        [$h, $m] = array_map('intval', array_pad(explode(':', $time), 2, 0));
        $part = match (true) {
            $h < 4 => 'রাত',
            $h < 6 => 'ভোর',
            $h < 12 => 'সকাল',
            $h < 15 => 'দুপুর',
            $h < 18 => 'বিকাল',
            $h < 19 => 'সন্ধ্যা',
            default => 'রাত',
        };
        $h12 = $h % 12 ?: 12;

        return $part.' '.bn($h12.':'.str_pad((string) $m, 2, '0', STR_PAD_LEFT));
    }
}
