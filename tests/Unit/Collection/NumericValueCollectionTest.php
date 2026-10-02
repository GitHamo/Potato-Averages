<?php

declare(strict_types=1);

namespace Tests\Unit\Collection;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\Collection\NumericValueCollection;
use Potato\Averages\Exceptions\InvalidAmountException;

class NumericValueCollectionTest extends TestCase
{
    public function testSumShouldReturnTheCorrectSumOfNumericValues(): void
    {
        $collection = NumericValueCollection::fromArray([1, 2, 3]);

        $sum = $collection->sum();

        static::assertEquals(6.0, $sum);
    }

    public function testCountShouldReturnTheCorrectCountOfNumericValues(): void
    {
        $collection = NumericValueCollection::fromArray([1, 2, 3]);

        $count = $collection->count();

        static::assertEquals(3, $count);
    }

    public function testFromArrayShouldCreateANewCollectionFromArray(): void
    {
        $values = [1, 2, 3];

        $collection = NumericValueCollection::fromArray($values);

        static::assertCount(3, $collection);
    }

    public function testSumShouldReturnTheCorrectSumOfNumericValuesWithPrecision(): void
    {
        $values = [1.12345, 2.98765, 3.45678];
        $collection = NumericValueCollection::fromArray($values);

        $actual = $collection->sum();

        static::assertEqualsWithDelta(7.56788, $actual, 0.00001, 'The sum of the numeric values should be 7.56788 with the defined precision.');
    }

    public function testDecimalSumKeepsDigitsBeyondFloatPrecision(): void
    {
        $collection = NumericValueCollection::fromArray(['99999999999999.99', '0.02']);

        static::assertSame('100000000000000.0100000000', $collection->decimalSum());
    }

    public function testSumsAmountsSmallerThanOneTenThousandth(): void
    {
        $collection = NumericValueCollection::fromArray([0.00002, -0.00001]);

        static::assertEqualsWithDelta(0.00001, $collection->sum(), 0.0000000001);
    }

    #[DataProvider('nonNumericTypesDataProvider')]
    public function testThrowsInvalidAmountForNonNumericTypes(mixed $value): void
    {
        static::expectException(InvalidAmountException::class);

        NumericValueCollection::fromArray([$value]);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function nonNumericTypesDataProvider(): array
    {
        return [
            'null' => [null],
            'bool' => [true],
            'array' => [[1]],
        ];
    }

    public function testSumShouldReturnZeroForEmptyCollection(): void
    {
        $collection = NumericValueCollection::fromArray([]);

        $actual = $collection->sum();

        static::assertEquals(0.0, $actual, 'The sum of an empty collection should be 0.0.');
    }

    public function testSumShouldRespectDefinedPrecision(): void
    {
        $values = [
            1.12345678901,  // More precision than the defined limit of 10 decimal places
            2.98765432109,
            3.45678912345
        ];
        $collection = NumericValueCollection::fromArray($values);

        $actual = $collection->sum();

        static::assertEqualsWithDelta(7.5679002335, $actual, 0.00000001, 'The sum should respect the precision of 10 decimal places.');
    }

    public function testSumShouldHandleExactPrecisionWithoutRounding(): void
    {
        $values = [
            1.1234567890,  // Exactly 10 decimal places
            2.9876543210,
            3.4567891230
        ];
        $collection = NumericValueCollection::fromArray($values);

        $actual = $collection->sum();

        static::assertEquals(7.567900233, $actual, 'The sum should not exceed the defined precision of 10 decimal places.');
    }
}
