<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\PeriodInterval;

class PeriodIntervalTest extends TestCase
{
    #[DataProvider('intervalsBetweenTwoDatesDataProvider')]
    public function testGetsIntervalsBetweenTwoDates(
        DateTimeImmutable $first,
        DateTimeImmutable $second,
        float $days,
        float $weeks,
        float $months,
        float $years
    ): void {
        $actual = new PeriodInterval($first, $second);

        static::assertEquals($days, $actual->days());
        static::assertEquals($weeks, $actual->weeks());
        static::assertEquals($months, $actual->months());
        static::assertEquals($years, $actual->years());
    }

    public static function intervalsBetweenTwoDatesDataProvider(): Generator
    {
        $createDate = fn (string $datetime): DateTimeImmutable => new DateTimeImmutable($datetime);

        yield 'two days' => [
            $createDate('15-12-2021'),
            $createDate('16-12-2021'),
            2,
            0.29,
            0.06,
            0.01,
        ];
        yield 'two days desc' => [
            $createDate('18-12-2021'),
            $createDate('17-12-2021'),
            -2,
            -0.29,
            -0.06,
            -0.01,
        ];
        yield 'same day' => [
            $createDate('13-12-2021'),
            $createDate('13-12-2021'),
            1,
            0.14,
            0.03,
            0,
        ];
        yield 'normal years' => [
            $createDate('27-02-2021'),
            $createDate('02-03-2021'),
            4,
            0.57,
            0.14,
            0.01,
        ];
        yield 'leap years' => [
            $createDate('27-02-2024'),
            $createDate('02-03-2024'),
            5,
            0.71,
            0.17,
            0.01,
        ];
        yield 'mixed with leap years' => [
            $createDate('2018-06-12'),
            $createDate('2024-12-14'),
            2378,
            339.71,
            78.1,
            6.51,
        ];
        yield 'first is older than second' => [
            $createDate('14-12-2022'),
            $createDate('14-12-2024'),
            732,
            104.57,
            24.03,
            2.0,
        ];
        yield 'second is older than first' => [
            $createDate('14-12-2024'),
            $createDate('14-12-2022'),
            -732,
            -104.57,
            -24.03,
            -2.0,
        ];
        yield 'whole calendar month of 28 days' => [
            $createDate('2025-02-01'),
            $createDate('2025-02-28'),
            28,
            4.0,
            1.0,
            0.08,
        ];
        yield 'whole calendar month of 30 days' => [
            $createDate('2025-04-01'),
            $createDate('2025-04-30'),
            30,
            4.29,
            1.0,
            0.08,
        ];
        yield 'whole calendar month of 31 days' => [
            $createDate('2025-01-01'),
            $createDate('2025-01-31'),
            31,
            4.43,
            1.0,
            0.08,
        ];
        yield 'whole non-leap year' => [
            $createDate('2025-01-01'),
            $createDate('2025-12-31'),
            365,
            52.14,
            12.0,
            1.0,
        ];
        yield 'whole leap year' => [
            $createDate('2024-01-01'),
            $createDate('2024-12-31'),
            366,
            52.29,
            12.0,
            1.0,
        ];
        yield 'several whole years' => [
            $createDate('2020-01-01'),
            $createDate('2024-12-31'),
            1827,
            261.0,
            60.0,
            5.0,
        ];
        yield 'shorter than one month' => [
            $createDate('2025-01-01'),
            $createDate('2025-01-13'),
            13,
            1.86,
            0.42,
            0.04,
        ];
        yield 'month that starts on the 31st' => [
            $createDate('2025-01-31'),
            $createDate('2025-02-28'),
            29,
            4.14,
            1.03,
            0.08,
        ];
        yield 'year that starts on a leap day' => [
            $createDate('2024-02-29'),
            $createDate('2025-02-27'),
            365,
            52.14,
            12.0,
            1.0,
        ];
    }

    public function testGivesExactLengthsForCalculation(): void
    {
        $actual = new PeriodInterval(
            new DateTimeImmutable('2025-01-01'),
            new DateTimeImmutable('2026-01-02'),
        );

        static::assertEqualsWithDelta(367 / 7, $actual->exactWeeks(), 1e-12);
        static::assertEqualsWithDelta(12 + 2 / 31, $actual->exactMonths(), 1e-12);
        static::assertEqualsWithDelta(1 + 2 / 365, $actual->exactYears(), 1e-12);
        static::assertSame(1.01, $actual->years());
    }

    public function testExactLengthsOfInvertedIntervalAreNegative(): void
    {
        $actual = new PeriodInterval(
            new DateTimeImmutable('2025-01-07'),
            new DateTimeImmutable('2025-01-01'),
        );

        static::assertSame(-1.0, $actual->exactWeeks());
    }

    public function testCountsCalendarDaysNotTwentyFourHourPeriods(): void
    {
        $actual = new PeriodInterval(
            new DateTimeImmutable('2025-01-01 23:30'),
            new DateTimeImmutable('2025-01-02 22:30'),
        );

        static::assertEquals(2, $actual->days());
    }

    public function testEarlierTimeOnSameCalendarDayIsOneDay(): void
    {
        $actual = new PeriodInterval(
            new DateTimeImmutable('2025-01-01 10:00'),
            new DateTimeImmutable('2025-01-01 09:00'),
        );

        static::assertEquals(1, $actual->days());
    }

    public function testReadsSecondDateInTimezoneOfFirst(): void
    {
        // 2025-01-02 02:00 in Berlin is still 2025-01-01 in New York.
        $actual = new PeriodInterval(
            new DateTimeImmutable('2025-01-01 09:00', new DateTimeZone('America/New_York')),
            new DateTimeImmutable('2025-01-02 02:00', new DateTimeZone('Europe/Berlin')),
        );

        static::assertEquals(1, $actual->days());
    }
}
