<?php

declare(strict_types=1);

namespace Potato\Averages\Dto;

class Average
{
    public function __construct(
        private float $value,
        private int $count,
    ) {
    }

    public function value(): float
    {
        return $this->value;
    }

    /**
     * Whole units in the divisor, rounded down, never below 1 for a non-empty input.
     * The value itself is divided by the fractional length, so value * count is not the total.
     */
    public function count(): int
    {
        return $this->count;
    }
}
