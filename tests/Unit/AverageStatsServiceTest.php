<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTime;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\AverageStatsService;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
use Potato\Averages\Exceptions\InvalidAmountException;
use Potato\Averages\Exceptions\SizeMismatchException;

class AverageStatsServiceTest extends TestCase
{
    public function testCalculatesCountMeanAverage(): void
    {
        $amounts = [
            12.5489,
            8.73,
            2.3,
            5.628,
            7.9801,
            4,
            0,
        ];

        $dates = [
            new DateTimeImmutable('23-10-2010'),
            new DateTimeImmutable('23-08-2009'),
            new DateTimeImmutable('15-10-2010'),
            new DateTimeImmutable('25-12-2010'),
            new DateTimeImmutable('26-12-2010'),
            new DateTimeImmutable('26-12-2010'),
            new DateTimeImmutable('27-12-2010'),
        ];
        $actual = AverageStatsService::mean($amounts, $dates);

        $expected = new AverageStats(
            new Average(5.8838571429, 7),
            new Average(0.0837134146, 492),
            new Average(0.5859939024, 70),
            new Average(2.548497006, 16),
            new Average(30.5553963415, 1),
        );

        static::assertEquals($expected, $actual);
    }

    public function testAssignsAmountsSumAsAverageToLongerTimePeriods(): void
    {
        $amounts = [
            54.89,
            62.8,
        ];

        $dates = [
            new DateTimeImmutable('10-05-2010'),
            new DateTimeImmutable('11-05-2010'),
        ];

        $expected = new AverageStats(
            new Average(58.845, 2),
            new Average(58.845, 2),
            new Average(117.69, 1),
            new Average(117.69, 1),
            new Average(117.69, 1),
        );

        // 117.69
        $actual = AverageStatsService::mean($amounts, $dates);

        static::assertEquals($expected, $actual);
    }

    public function testReturnsZeroAveragesForEmptyInput(): void
    {
        $expected = new AverageStats(
            new Average(0, 0),
            new Average(0, 0),
            new Average(0, 0),
            new Average(0, 0),
            new Average(0, 0),
        );

        $actual = AverageStatsService::mean([], []);

        static::assertEquals($expected, $actual);
    }

    /**
     * @param 'week'|'month'|'year' $unit
     */
    #[DataProvider('fractionalSpansDataProvider')]
    public function testDividesByFractionalLengthOfSpan(
        string $oldest,
        string $newest,
        string $unit,
        float $expectedValue,
        int $expectedCount
    ): void {
        $actual = AverageStatsService::mean(
            [1000, 2000],
            [new DateTimeImmutable($oldest), new DateTimeImmutable($newest)]
        );

        $average = match ($unit) {
            'week' => $actual->week(),
            'month' => $actual->month(),
            'year' => $actual->year(),
        };

        static::assertEqualsWithDelta($expectedValue, $average->value(), 0.005);
        static::assertSame($expectedCount, $average->count());
    }

    public static function fractionalSpansDataProvider(): Generator
    {
        yield 'January and 27 of 28 February days' => ['2025-01-01', '2025-02-27', 'month', 1527.27, 1];
        yield '13 days is 13/7 weeks' => ['2025-01-01', '2025-01-13', 'week', 1615.38, 1];
        yield 'one year and 336 of 366 days' => ['2023-01-01', '2024-12-01', 'year', 1564.10, 1];
        yield 'two whole calendar months' => ['2025-01-01', '2025-02-28', 'month', 1500.00, 2];
        yield 'two months and one of 31 days' => ['2025-01-01', '2025-03-01', 'month', 1476.19, 2];
        yield '367 days is not rounded to 1.01 years' => ['2025-01-01', '2026-01-02', 'year', 2983.65, 1];
        yield 'whole calendar year is 12 months' => ['2025-01-01', '2025-12-31', 'month', 250.00, 12];
        yield 'whole calendar year is 1 year' => ['2025-01-01', '2025-12-31', 'year', 3000.00, 1];
        yield 'whole leap year is 1 year' => ['2024-01-01', '2024-12-31', 'year', 3000.00, 1];
    }

    public function testSingleRecordGivesTotalForEveryPeriod(): void
    {
        $expected = new AverageStats(...array_fill(0, 5, new Average(3000.0, 1)));

        $actual = AverageStatsService::mean([3000], [new DateTimeImmutable('2025-01-01')]);

        static::assertEquals($expected, $actual);
    }

    public function testRecordsOnSameDayGiveTotalForEveryPeriod(): void
    {
        $expected = new AverageStats(
            new Average(1000.0, 3),
            new Average(3000.0, 1),
            new Average(3000.0, 1),
            new Average(3000.0, 1),
            new Average(3000.0, 1),
        );

        $actual = AverageStatsService::mean(
            [500, 1000, 1500],
            [
                new DateTimeImmutable('2025-01-01 08:00'),
                new DateTimeImmutable('2025-01-01 12:00'),
                new DateTimeImmutable('2025-01-01 20:00'),
            ]
        );

        static::assertEquals($expected, $actual);
    }

    #[DataProvider('roundedAveragesDataProvider')]
    public function testRoundsAverageHalfUpAtTenDecimals(int $first, int $second, float $expected): void
    {
        $actual = AverageStatsService::mean(
            [$first, $second],
            [new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2025-01-03')]
        );

        static::assertSame($expected, $actual->day()->value());
    }

    public static function roundedAveragesDataProvider(): Generator
    {
        yield 'two thirds rounds up' => [1, 1, 0.6666666667];
        yield 'one third rounds down' => [1, 0, 0.3333333333];
        yield 'negative two thirds rounds away from zero' => [-1, -1, -0.6666666667];
    }

    public function testAcceptsMutableDates(): void
    {
        $actual = AverageStatsService::mean(
            [1000, 2000],
            [new DateTime('2025-01-01'), new DateTime('2025-02-28')]
        );

        static::assertSame(1500.0, $actual->month()->value());
    }

    public function testZeroAmountsGiveZeroAverages(): void
    {
        $actual = AverageStatsService::mean(
            [0, 0],
            [new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2025-02-28')]
        );

        static::assertSame(0.0, $actual->count()->value());
        static::assertSame(0.0, $actual->month()->value());
        static::assertSame(0.0, $actual->year()->value());
    }

    /**
     * @param array<int|float|string> $amounts
     */
    #[DataProvider('extremeAmountsDataProvider')]
    public function testAveragesVerySmallAndVeryLargeAmounts(array $amounts, float $expectedTotal): void
    {
        $dates = array_fill(0, count($amounts), new DateTimeImmutable('2025-01-01'));

        $actual = AverageStatsService::mean($amounts, $dates);

        static::assertSame($expectedTotal, $actual->day()->value());
    }

    public static function extremeAmountsDataProvider(): Generator
    {
        yield 'amount below one ten-thousandth' => [[0.00001], 0.00001];
        yield 'total below one ten-thousandth' => [[0.00002, -0.00001], 0.00001];
        yield 'amount of 16 digits' => [[1234567890123456], 1234567890123456.0];
        yield 'large string amounts' => [['99999999999999.99', '0.01'], 100000000000000.0];
        yield 'amount with 15 significant digits' => [[123456789012.345], 123456789012.345];
    }

    public function testRejectsInfiniteAmount(): void
    {
        static::expectException(InvalidAmountException::class);

        AverageStatsService::mean([INF], [new DateTimeImmutable('2025-01-01')]);
    }

    public function testRejectsMissingAmount(): void
    {
        static::expectException(InvalidAmountException::class);

        // @phpstan-ignore argument.type
        AverageStatsService::mean([null], [new DateTimeImmutable('2025-01-01')]);
    }

    public function testThrowsExceptionWhenAmountAndDateCountsDoNotMatch(): void
    {
        static::expectException(SizeMismatchException::class);

        AverageStatsService::mean([1, 2], [new DateTimeImmutable()]);
    }
}
