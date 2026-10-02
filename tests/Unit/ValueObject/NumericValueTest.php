<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObject;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\Exceptions\InvalidAmountException;
use Potato\Averages\ValueObject\NumericValue;

class NumericValueTest extends TestCase
{
    #[DataProvider('validNumericValuesDataProvider')]
    public function testConstructorShouldAcceptValidNumericValues(int|float|string $value, float $expected): void
    {
        $actual = new NumericValue($value);

        static::assertEquals($expected, $actual->value(), "The numeric value should be {$expected}.");
    }

    #[DataProvider('invalidValuesDataProvider')]
    public function testThrowsExceptionForNonNumericValue(string $value): void
    {
        static::expectException(InvalidAmountException::class);

        new NumericValue($value);
    }
    
    #[DataProvider('decimalsDataProvider')]
    public function testGivesPlainDecimalStringWithoutExponent(int|float|string $value, string $expected): void
    {
        $actual = new NumericValue($value);

        static::assertSame($expected, $actual->decimal());
    }

    #[DataProvider('nonFiniteValuesDataProvider')]
    public function testThrowsExceptionForNonFiniteValue(int|float|string $value): void
    {
        static::expectException(InvalidAmountException::class);

        new NumericValue($value);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function decimalsDataProvider(): array
    {
        return [
            'integer' => [4, '4'],
            'float' => [12.5489, '12.5489'],
            'whole float' => [3.0, '3'],
            'small float' => [0.00001, '0.00001'],
            'small string' => ['0.00001', '0.00001'],
            'negative small float' => [-0.00002, '-0.00002'],
            'large float' => [1e15, '1000000000000000'],
            'large string keeps every digit' => ['99999999999999.99', '99999999999999.99'],
            'string longer than float precision' => ['123456789012345678', '123456789012345678'],
            'exponent string' => ['1e3', '1000'],
            'padded string' => [' 5 ', '5'],
            'no leading digit' => ['-.5', '-0.5'],
            'explicit plus' => ['+2.50', '2.5'],
            'negative zero' => ['-0.0', '0'],
        ];
    }

    /**
     * @return array<array<mixed>>
     */
    public static function nonFiniteValuesDataProvider(): array
    {
        return [
            'infinity' => [INF],
            'negative infinity' => [-INF],
            'not a number' => [NAN],
            'string that overflows' => ['1e999'],
        ];
    }

    /**
     * @return array<array<mixed>>
     */
    public static function validNumericValuesDataProvider(): array
    {
        return [
            ['10.5', 10.5],
            [10.5, 10.5],
            ['0', 0.0],
            [0, 0.0],
            ['-5.5', -5.5],
            [-5.5, -5.5],
        ];
    }

    /**
     * @return array<array<mixed>>
     */
    public static function invalidValuesDataProvider(): array
    {
        return [
            'non-numeric' => ['non-numeric'],
            'empty-string' => [''],
        ];
    }
}
