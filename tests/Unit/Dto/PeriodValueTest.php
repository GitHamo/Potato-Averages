<?php

declare(strict_types=1);

namespace Tests\Unit\Dto;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\Dto\PeriodValue;
use Potato\Averages\Exceptions\InvalidAmountException;
use Potato\Averages\Exceptions\InvalidPeriodException;

class PeriodValueTest extends TestCase
{
    public function testHasAccessorsToValueAndPeriod(): void
    {
        $start = new DateTimeImmutable('2026-01-01');
        $end = new DateTimeImmutable('2026-01-11');

        $model = new PeriodValue('2.5', $start, $end);

        static::assertSame(2.5, $model->value());
        static::assertSame($start, $model->start());
        static::assertSame($end, $model->end());
    }

    public function testLengthIsCalendarDaysFromStartToEnd(): void
    {
        $model = new PeriodValue(
            1,
            new DateTimeImmutable('2026-01-01 23:00'),
            new DateTimeImmutable('2026-01-11 01:00'),
        );

        static::assertSame(10, $model->length());
    }

    #[DataProvider('periodsAcrossOffsetChanges')]
    public function testLengthIgnoresOffsetChanges(string $start, string $end): void
    {
        $model = new PeriodValue(1, new DateTimeImmutable($start), new DateTimeImmutable($end));

        static::assertSame(2, $model->length());
    }

    public static function periodsAcrossOffsetChanges(): Generator
    {
        yield 'clocks forward' => ['2026-03-28 12:00 +01:00', '2026-03-30 00:30 +02:00'];
        yield 'clocks back' => ['2026-10-24 23:30 +02:00', '2026-10-26 00:30 +01:00'];
    }

    public function testLengthIsZeroForSameDay(): void
    {
        $model = new PeriodValue(
            1,
            new DateTimeImmutable('2026-01-11 08:00'),
            new DateTimeImmutable('2026-01-11 20:00'),
        );

        static::assertSame(0, $model->length());
    }

    public function testAcceptsNegativeAndZeroValues(): void
    {
        $date = new DateTimeImmutable('2026-01-11');

        static::assertSame(-3.5, (new PeriodValue(-3.5, $date, $date))->value());
        static::assertSame(0.0, (new PeriodValue(0, $date, $date))->value());
    }

    public function testThrowsOnNonNumericValue(): void
    {
        static::expectException(InvalidAmountException::class);

        new PeriodValue('abc', new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-01-02'));
    }

    #[DataProvider('endsBeforeStart')]
    public function testThrowsWhenEndDateIsBeforeStartDate(string $start, string $end): void
    {
        static::expectException(InvalidPeriodException::class);

        new PeriodValue(1, new DateTimeImmutable($start), new DateTimeImmutable($end));
    }

    public static function endsBeforeStart(): Generator
    {
        yield 'earlier day' => ['2026-01-02', '2026-01-01'];
        yield 'earlier calendar date, later instant' => ['2026-01-02 00:30 +00:00', '2026-01-01 23:00 -05:00'];
    }

    public function testAcceptsEndOnLaterCalendarDateAtEarlierInstant(): void
    {
        $model = new PeriodValue(
            1,
            new DateTimeImmutable('2026-01-10 23:00 -05:00'),
            new DateTimeImmutable('2026-01-11 01:00 +00:00'),
        );

        static::assertSame(1, $model->length());
    }
}
