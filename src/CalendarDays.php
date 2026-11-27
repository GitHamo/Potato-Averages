<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Counts days between calendar dates, each date read in its own offset.
 * A daylight saving change or an offset change between the two dates
 * does not make the count a day short or long.
 */
final class CalendarDays
{
    /**
     * Signed number of days from $from to $to: negative when $to is the earlier date.
     */
    public static function between(DateTimeInterface $from, DateTimeInterface $to): int
    {
        return intdiv(self::midnightUtc($to) - self::midnightUtc($from), 86400);
    }

    private static function midnightUtc(DateTimeInterface $date): int
    {
        return (new DateTimeImmutable($date->format('Y-m-d'), new DateTimeZone('UTC')))->getTimestamp();
    }
}
