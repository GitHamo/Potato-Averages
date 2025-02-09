<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Potato\Averages\AverageStatsService;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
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
            new Average(5.8838571428, 7),
            new Average(0.0837134146, 492),
            new Average(0.5883857142, 70),
            new Average(2.5741875, 16),
            new Average(41.187, 1),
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

    public function testThrowsExceptionWhenAmountAndDateCountsDoNotMatch(): void
    {
        static::expectException(SizeMismatchException::class);

        AverageStatsService::mean([1, 2], [new DateTimeImmutable()]);
    }
}
