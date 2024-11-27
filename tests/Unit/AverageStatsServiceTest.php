<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Potato\Averages\AverageStatsService;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
use Potato\Averages\Exceptions\InvalidAmountException;
use Potato\Averages\Exceptions\InvalidDateException;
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
        // 41.187
        $actual = AverageStatsService::mean($amounts, $dates);

        $expected = new AverageStats(
            new Average(5.883857142857143, 7),
            new Average(0.08371341463414633, 492),
            new Average(0.5859581732821169, 70),
            new Average(2.5114024390243905, 16),
            new Average(30.508888888888887, 1),
        );

        static::assertEquals($expected, $actual);

        // testCalcsCountMeanAverage
        // static::assertSame(5.883857142857143, $actual[self::AVERAGE_COUNT]);
        // testCalcsDailyMeanAverage
        // static::assertSame(83.71341463414634, $actual[self::AVERAGE_DAYS]);
        // testCalcsWeeklyMeanAverage
        // static::assertSame(0.5800985915492958, $actual[self::AVERAGE_WEEKS]);
        // testCalcsMonthlyMeanAverage
        // static::assertSame(2.422764705882353, $actual[self::AVERAGE_MONTHS]);
        // testCalcsYearlyMeanAverage
        // static::assertSame(20593.5, $actual[self::AVERAGE_YEARS]);
    }

    public function testAssignAmountsSumAsAverageToLongerPeriods(): void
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

    public function testHandlesEmptyInput(): void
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

    public function testThrowsExceptionInCaseOfValuesAndDatesCountDoesNotMatch(): void
    {
        static::expectException(SizeMismatchException::class);

        AverageStatsService::mean([1, 2], [new DateTimeImmutable()]);
    }

    public function testThrowsExceptionInCaseOfNonNumericAmountProvided(): void
    {
        static::expectException(InvalidAmountException::class);

        AverageStatsService::mean(['foo', 2], [new DateTimeImmutable(), new DateTimeImmutable()]);
    }

    public function testThrowsExceptionInCaseOfDateWithInvalidTypeProvided(): void
    {
        static::expectException(InvalidDateException::class);

        AverageStatsService::mean([1, '2'], ['13-12-2010', new DateTimeImmutable()]);
    }
}
