<?php

declare(strict_types=1);

namespace Potato\Averages\ValueObject;

use Potato\Averages\Exceptions\InvalidAmountException;

final class NumericValue
{
    private float $value;

    public function __construct(int|float|string $value)
    {
        if (!is_numeric($value)) {
            throw new InvalidAmountException("Value must be numeric.");
        }

        $this->value = (float) $value;
    }

    public function value(): float
    {
        return $this->value;
    }
}
