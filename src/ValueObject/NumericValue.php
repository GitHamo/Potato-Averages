<?php

declare(strict_types=1);

namespace Potato\Averages\ValueObject;

use Potato\Averages\Exceptions\InvalidAmountException;

final class NumericValue
{
    private const string NUMBER_PATTERN = '/^([+-]?)(\d*)\.?(\d*)(?:E([+-]?\d+))?$/i';
    private const string WHITESPACE = " \t\n\r\v\f";

    private float $value;
    /** @var numeric-string */
    private string $decimal;

    public function __construct(int|float|string $value)
    {
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new InvalidAmountException("Value must be numeric.");
        }

        $this->value = (float) $value;
        $this->decimal = self::toDecimal($value);
    }

    public function value(): float
    {
        return $this->value;
    }

    /**
     * Plain decimal notation that bcmath accepts: no exponent, no padding.
     * A string without exponent keeps every digit it was given.
     *
     * @return numeric-string
     */
    public function decimal(): string
    {
        return $this->decimal;
    }

    /**
     * @return numeric-string
     */
    private static function toDecimal(int|float|string $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $text = is_string($value) ? trim($value, self::WHITESPACE) : var_export($value, true);

        if (is_string($value) && stripos($text, 'e') !== false) {
            // The exponent of a float is bounded, the exponent of a string is not.
            $text = var_export((float) $value, true);
        }

        if (preg_match(self::NUMBER_PATTERN, $text, $parts) !== 1) {
            throw new InvalidAmountException("Value must be numeric.");
        }

        [, $sign, $integer, $fraction] = $parts;
        $digits = $integer . $fraction;
        $point = strlen($integer) + (int) ($parts[4] ?? 0);

        if ($point <= 0) {
            $digits = str_repeat('0', 1 - $point) . $digits;
            $point = 1;
        }

        $digits = str_pad($digits, $point, '0');
        $integer = ltrim(substr($digits, 0, $point), '0') ?: '0';
        $fraction = rtrim(substr($digits, $point), '0');
        $decimal = $fraction === '' ? $integer : $integer . '.' . $fraction;

        $decimal = $sign === '-' && $decimal !== '0' ? '-' . $decimal : $decimal;
        assert(is_numeric($decimal));

        return $decimal;
    }
}
