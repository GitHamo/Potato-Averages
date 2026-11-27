<?php

declare(strict_types=1);

namespace Potato\Averages\Dto;

use DateTimeImmutable;
use Potato\Averages\CalendarDays;
use Potato\Averages\Exceptions\InvalidPeriodException;
use Potato\Averages\ValueObject\NumericValue;

/**
 * A value that covers a period, from a start date to an end date.
 */
class PeriodValue
{
    private float $value;
    private int $length;

    /**
     * @throws \Potato\Averages\Exceptions\InvalidAmountException
     * @throws \Potato\Averages\Exceptions\InvalidPeriodException when the end date is before the start date
     */
    public function __construct(
        int|float|string $value,
        private DateTimeImmutable $start,
        private DateTimeImmutable $end,
    ) {
        $this->value = (new NumericValue($value))->value();
        $this->length = CalendarDays::between($start, $end);

        if ($this->length < 0) {
            throw new InvalidPeriodException('End date must not be before start date.');
        }
    }

    public function value(): float
    {
        return $this->value;
    }

    public function start(): DateTimeImmutable
    {
        return $this->start;
    }

    public function end(): DateTimeImmutable
    {
        return $this->end;
    }

    /**
     * Calendar days from the start date to the end date, 0 or more.
     */
    public function length(): int
    {
        return $this->length;
    }
}
