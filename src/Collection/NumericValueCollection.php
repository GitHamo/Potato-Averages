<?php

declare(strict_types=1);

namespace Potato\Averages\Collection;

use Countable;
use Potato\Averages\Exceptions\InvalidAmountException;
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
        return (float) $this->decimalSum();
    }

    /**
     * Sum as a decimal string, so digits beyond float precision survive.
     *
     * @return numeric-string
     */
    public function decimalSum(): string
    {
        return array_reduce($this->numericValues, fn (string $carry, NumericValue $numericValue): string => bcadd($carry, $numericValue->decimal(), self::BC_PRECISION), '0');
    }

    public function count(): int
    {
        return count($this->numericValues);
    }

    /**
     * @param array<mixed> $values
     * @throws InvalidAmountException
     */
    public static function fromArray(array $values): self
    {
        $numericValues = array_map(fn ($value): NumericValue => self::validateValue($value), $values);

        return new self($numericValues);
    }

    private static function validateValue(mixed $value): NumericValue
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            throw new InvalidAmountException("Value must be numeric.");
        }

        return new NumericValue($value);
    }
}
