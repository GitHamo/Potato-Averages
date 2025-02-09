<?php

declare(strict_types=1);

namespace Potato\Averages\Collection;

use Countable;
use Potato\Averages\ValueObject\NumericValue;

class NumericValueCollection implements Countable
{
    private const int BC_PRECISION = 10;

    /**
     * @param array<NumericValue> $numericValues
     */
    private function __construct(private array $numericValues)
    {

    }

    public function sum(): float
    {
        $sum = array_reduce($this->numericValues, fn (string $carry, NumericValue $numericValue): string => bcadd($carry, (string) $numericValue->value(), self::BC_PRECISION), '0');

        return (float) $sum;
    }

    public function count(): int
    {
        return count($this->numericValues);
    }

    /**
     * @param array<mixed> $values
     */
    public static function fromArray(array $values): self
    {
        $numericValues = array_map(fn ($value) => new NumericValue($value), $values);

        return new self($numericValues);
    }
}
