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
    public function testConstructorShouldAcceptValidNumericValues($value, float $expected): void
    {
        $actual = new NumericValue($value);

        static::assertEquals($expected, $actual->value(), "The numeric value should be {$expected}.");
    }

    #[DataProvider('invalidValuesDataProvider')]
    public function testThrowsExceptionForNonNumericValue($value): void
    {
        static::expectException(InvalidAmountException::class);

        new NumericValue($value);
    }
    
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

    public static function invalidValuesDataProvider(): array
    {
        return [
            'non-numeric' => ['non-numeric'],
            'empty-string' => [''],
        ];
    }
}
