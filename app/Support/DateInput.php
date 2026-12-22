<?php

namespace App\Support;

class DateInput
{
    /**
     * Forms show dates as dd/mm/yyyy, while validation and storage work with yyyy-mm-dd. Anything else is returned unchanged.
     */
    public static function toIso(mixed $date): mixed
    {
        if (is_string($date) && preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $date, $parts)) {
            return sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);
        }

        return $date;
    }
}
