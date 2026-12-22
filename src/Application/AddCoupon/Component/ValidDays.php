<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use DateTimeZone;
use Safe\DateTimeImmutable;

/** A coupon's days as moments: from the first second of the first day to the last one of the last. */
final class ValidDays
{
    private function __construct()
    {
    }

    public static function start(string $day, DateTimeZone $zone): string
    {
        return new DateTimeImmutable("$day 00:00:00", $zone)->format(DateTimeImmutable::ATOM);
    }

    public static function end(string $day, DateTimeZone $zone): string
    {
        return new DateTimeImmutable("$day 23:59:59", $zone)->format(DateTimeImmutable::ATOM);
    }
}
