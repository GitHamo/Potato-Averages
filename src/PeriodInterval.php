<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateInterval;
use DateTimeImmutable;

class PeriodInterval
{
    private const string FORMAT = "%r%a";
    private const int PRECISION = 2;
    private const int EXTRA_DAYS = 1;
    private const int DAYS = 1;
    private const int WEEKS = 7;
    private const int MONTHS = 30;
    private const int YEARS = 365;

    private readonly DateInterval $interval;

    public function __construct(
        DateTimeImmutable $first,
        DateTimeImmutable $second,
    ) {
        $this->interval = date_diff($first, $second);
    }

    public function days(): float
    {
        return $this->getInterval(self::DAYS);
    }

    public function weeks(): float
    {
        return $this->getInterval(self::WEEKS);
    }

    public function months(): float
    {
        return $this->getInterval(self::MONTHS);
    }

    public function years(): float
    {
        return $this->getInterval(self::YEARS);
    }

    private function getInterval(int $factor): float
    {
        $days = floatval($this->interval->format(self::FORMAT));

        $extraDays = self::EXTRA_DAYS;

        if ($this->interval->invert) {
            // interval is negative
            $extraDays = -$extraDays;
        }

        $days += $extraDays;

        return round($days / $factor, self::PRECISION, PHP_ROUND_HALF_DOWN);
    }
}
