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

    public function count(): int
    {
        return $this->count;
    }
}
