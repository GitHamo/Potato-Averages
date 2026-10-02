<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeImmutable;
use DateTimeZone;

class PeriodInterval
{
    private const int PRECISION = 2;
    private const int EXTRA_DAYS = 1;
    private const int WEEKS = 7;
    private const int MONTHS = 1;
    private const int YEARS = 12;

    /** First calendar day of the span. */
    private readonly DateTimeImmutable $start;

    /** Day after the last calendar day of the span, so both ends are counted. */
    private readonly DateTimeImmutable $end;

    private readonly bool $inverted;

    /**
     * Compares calendar dates, not timestamps: time of day is ignored
     * and the second date is read in the timezone of the first.
     */
    public function __construct(
        DateTimeImmutable $first,
        DateTimeImmutable $second,
    ) {
        $firstDay = self::calendarDay($first);
        $secondDay = self::calendarDay($second->setTimezone($first->getTimezone()));

        $this->inverted = $secondDay < $firstDay;
        $this->start = $this->inverted ? $secondDay : $firstDay;
        $this->end = ($this->inverted ? $firstDay : $secondDay)->modify('+' . self::EXTRA_DAYS . ' day');
    }

    public function days(): float
    {
        return $this->signed(self::daysBetween($this->start, $this->end));
    }

    public function weeks(): float
    {
        return self::rounded($this->exactWeeks());
    }

    public function months(): float
    {
        return self::rounded($this->exactMonths());
    }

    public function years(): float
    {
        return self::rounded($this->exactYears());
    }

    /**
     * The exact* lengths are not rounded: use them to calculate, the rounded ones to display.
     */
    public function exactWeeks(): float
    {
        return $this->signed(self::daysBetween($this->start, $this->end) / self::WEEKS);
    }

    public function exactMonths(): float
    {
        return $this->signed($this->calendarUnits(self::MONTHS));
    }

    public function exactYears(): float
    {
        return $this->signed($this->calendarUnits(self::YEARS));
    }

    /**
     * Whole calendar units between start and end, plus the remaining days
     * as a fraction of the unit they fall in.
     */
    private function calendarUnits(int $monthsPerUnit): float
    {
        $monthsApart = ((int) $this->end->format('Y') - (int) $this->start->format('Y')) * 12
            + (int) $this->end->format('n') - (int) $this->start->format('n');
        $whole = intdiv($monthsApart, $monthsPerUnit);

        if (self::addMonths($this->start, $whole * $monthsPerUnit) > $this->end) {
            $whole--;
        }

        $unitStart = self::addMonths($this->start, $whole * $monthsPerUnit);
        $unitEnd = self::addMonths($this->start, ($whole + 1) * $monthsPerUnit);

        return $whole + self::daysBetween($unitStart, $this->end) / self::daysBetween($unitStart, $unitEnd);
    }

    private function signed(float $length): float
    {
        // interval is negative when inverted
        return $this->inverted ? -$length : $length;
    }

    private static function rounded(float $length): float
    {
        return round($length, self::PRECISION);
    }

    private static function calendarDay(DateTimeImmutable $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d'), new DateTimeZone('UTC'));
    }

    private static function daysBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return (int) $from->diff($to)->days;
    }

    /**
     * Adds months without overflow: Jan 31 plus one month is the last day of February.
     */
    private static function addMonths(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $monthIndex = (int) $date->format('Y') * 12 + (int) $date->format('n') - 1 + $months;
        $firstOfMonth = $date->setDate(intdiv($monthIndex, 12), $monthIndex % 12 + 1, 1);
        $day = min((int) $date->format('j'), (int) $firstOfMonth->format('t'));

        return $firstOfMonth->setDate((int) $firstOfMonth->format('Y'), (int) $firstOfMonth->format('n'), $day);
    }
}
