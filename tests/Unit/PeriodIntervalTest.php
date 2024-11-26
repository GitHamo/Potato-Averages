<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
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
            0.07,
            0.01,
        ];
        yield 'two days desc' => [
            $createDate('18-12-2021'),
            $createDate('17-12-2021'),
            -2,
            -0.29,
            -0.07,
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
            0.13,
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
            79.27,
            6.52,
        ];
        yield 'first is older than second' => [
            $createDate('14-12-2022'),
            $createDate('14-12-2024'),
            732,
            104.57,
            24.4,
            2.01,
        ];
        yield 'second is older than first' => [
            $createDate('14-12-2024'),
            $createDate('14-12-2022'),
            -732,
            -104.57,
            -24.4,
            -2.01,
        ];
    }
}
