<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeImmutable;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Potato\Averages\Dto\PeriodValue;
use Potato\Averages\Exceptions\InvalidHalfLifeException;
use Potato\Averages\Exceptions\WeightOverflowException;
use Potato\Averages\WeightedStatsService;

class WeightedStatsServiceTest extends TestCase
{
    private const float DELTA = 1e-9;

    public function testWeightsEachItemByTheAverageDecayOverItsPeriod(): void
    {
        $stats = WeightedStatsService::compute(
            self::workedExampleItems(),
            new DateTimeImmutable('2026-01-21'),
            10.0,
        );

        [$older, $newer] = $stats->weights();
        static::assertEqualsWithDelta(0.25 / M_LN2, $older, self::DELTA);
        static::assertEqualsWithDelta(0.5 / M_LN2, $newer, self::DELTA);
        static::assertEqualsWithDelta(2 * $older, $newer, self::DELTA);
        static::assertEqualsWithDelta(1 / 6, $stats->ratio(), self::DELTA);
        static::assertEqualsWithDelta(10.0, $stats->meanLength(), self::DELTA);
        static::assertEqualsWithDelta(5 / 3, $stats->meanValue(), self::DELTA);
        static::assertEqualsWithDelta(1.8, $stats->effectiveCount(), self::DELTA);
    }

    public function testWithoutHalfLifeGivesThePlainFigures(): void
    {
        $stats = WeightedStatsService::compute(
            self::workedExampleItems(),
            new DateTimeImmutable('2026-01-21'),
            null,
        );

        static::assertSame([1.0, 1.0], $stats->weights());
        static::assertEqualsWithDelta(0.15, $stats->ratio(), self::DELTA);
        static::assertEqualsWithDelta(10.0, $stats->meanLength(), self::DELTA);
        static::assertEqualsWithDelta(1.5, $stats->meanValue(), self::DELTA);
        static::assertEqualsWithDelta(2.0, $stats->effectiveCount(), self::DELTA);
    }

    public function testWithoutHalfLifeRatioIsSumOfValuesOverSumOfLengths(): void
    {
        $items = [
            self::item(3.2, '2025-11-03', '2025-11-07'),
            self::item(7, '2025-12-20', '2025-12-29'),
            self::item(0.5, '2026-01-02', '2026-01-03'),
            self::item(-1, '2026-01-05', '2026-01-05'),
            self::item(12.25, '2026-01-09', '2026-01-15'),
        ];

        $stats = WeightedStatsService::compute($items, new DateTimeImmutable('2026-01-21'), null);

        static::assertSame([1.0, 1.0, 1.0, 1.0, 1.0], $stats->weights());
        static::assertEqualsWithDelta(21.95 / 20, $stats->ratio(), self::DELTA);
        static::assertEqualsWithDelta(4.0, $stats->meanLength(), self::DELTA);
        static::assertEqualsWithDelta(4.39, $stats->meanValue(), self::DELTA);
        static::assertEqualsWithDelta(5.0, $stats->effectiveCount(), self::DELTA);
    }

    #[DataProvider('otherReferenceDates')]
    public function testReferenceDateScalesWeightsButNotTheFigures(string $reference, float $factor): void
    {
        $stats = WeightedStatsService::compute(self::workedExampleItems(), new DateTimeImmutable($reference), 10.0);

        static::assertEqualsWithDelta([0.25 / M_LN2 * $factor, 0.5 / M_LN2 * $factor], $stats->weights(), self::DELTA);
        static::assertNotEqualsWithDelta(0.75 / M_LN2, $stats->sumOfWeights(), self::DELTA);
        static::assertEqualsWithDelta(1 / 6, $stats->ratio(), self::DELTA);
        static::assertEqualsWithDelta(10.0, $stats->meanLength(), self::DELTA);
        static::assertEqualsWithDelta(5 / 3, $stats->meanValue(), self::DELTA);
        static::assertEqualsWithDelta(1.8, $stats->effectiveCount(), self::DELTA);
    }

    public static function otherReferenceDates(): Generator
    {
        yield 'one day later' => ['2026-01-22', 2 ** (-1 / 10)];
        yield 'months later' => ['2026-04-17', 2 ** (-86 / 10)];
        yield 'before every item' => ['2025-12-01', 2 ** (51 / 10)];
    }

    public function testWeightOfZeroLengthItemIsTheDecayAtItsDate(): void
    {
        $stats = WeightedStatsService::compute(
            [self::item(1, '2026-01-11', '2026-01-11')],
            new DateTimeImmutable('2026-01-21'),
            10.0,
        );

        static::assertEqualsWithDelta([0.5], $stats->weights(), self::DELTA);
    }

    public function testCountsAgesInCalendarDaysAcrossOffsetChanges(): void
    {
        $stats = WeightedStatsService::compute(
            [self::item(1, '2026-03-30 00:30 +02:00', '2026-03-30 00:30 +02:00')],
            new DateTimeImmutable('2026-04-09 23:59 +02:00'),
            10.0,
        );

        static::assertEqualsWithDelta([0.5], $stats->weights(), self::DELTA);
    }

    public function testItemEndingAfterReferenceWeighsMoreThanOne(): void
    {
        $stats = WeightedStatsService::compute(
            [self::item(1, '2026-01-25', '2026-01-31')],
            new DateTimeImmutable('2026-01-21'),
            10.0,
        );

        static::assertGreaterThan(1.0, $stats->weights()[0]);
    }

    public function testEmptyListGivesZeroSumsAndNullFigures(): void
    {
        $stats = WeightedStatsService::compute([], new DateTimeImmutable('2026-01-21'), 10.0);

        static::assertSame([], $stats->weights());
        static::assertSame(0.0, $stats->sumOfWeights());
        static::assertSame(0.0, $stats->weightedSumOfValues());
        static::assertSame(0.0, $stats->weightedSumOfLengths());
        static::assertSame(0.0, $stats->sumOfSquaredWeights());
        static::assertNull($stats->ratio());
        static::assertNull($stats->meanLength());
        static::assertNull($stats->meanValue());
        static::assertSame(0.0, $stats->effectiveCount());
    }

    public function testOnlyZeroLengthItemsGiveNullRatio(): void
    {
        $stats = WeightedStatsService::compute(
            [self::item(2, '2026-01-11', '2026-01-11'), self::item(3, '2026-01-15', '2026-01-15')],
            new DateTimeImmutable('2026-01-21'),
            10.0,
        );

        static::assertNull($stats->ratio());
        static::assertSame(0.0, $stats->meanLength());
    }

    public function testNewerItemWeighsMoreAndShorterHalfLifeWidensTheGap(): void
    {
        $items = [
            self::item(1, '2026-01-01', '2026-01-05'),
            self::item(1, '2026-01-10', '2026-01-14'),
        ];
        $reference = new DateTimeImmutable('2026-01-21');

        [$olderLong, $newerLong] = WeightedStatsService::compute($items, $reference, 10.0)->weights();
        [$olderShort, $newerShort] = WeightedStatsService::compute($items, $reference, 3.0)->weights();

        static::assertGreaterThan($olderLong, $newerLong);
        static::assertGreaterThan($olderShort, $newerShort);
        static::assertGreaterThan($newerLong / $olderLong, $newerShort / $olderShort);
    }

    #[DataProvider('invalidHalfLives')]
    public function testThrowsOnHalfLifeOfZeroOrBelow(float $halfLife): void
    {
        static::expectException(InvalidHalfLifeException::class);

        WeightedStatsService::compute(self::workedExampleItems(), new DateTimeImmutable('2026-01-21'), $halfLife);
    }

    public static function invalidHalfLives(): Generator
    {
        yield 'zero' => [0.0];
        yield 'negative' => [-1.0];
    }

    #[DataProvider('overflowingItems')]
    public function testThrowsWhenWeightsOverflow(float $value, string $start, string $end): void
    {
        static::expectException(WeightOverflowException::class);

        WeightedStatsService::compute([self::item($value, $start, $end)], new DateTimeImmutable('2026-01-01'), 1.0);
    }

    public static function overflowingItems(): Generator
    {
        yield 'weight' => [1, '2029-01-01', '2029-01-10'];
        yield 'squared weight' => [1, '2027-08-24', '2027-08-24'];
        yield 'weighted value' => [1e300, '2026-01-31', '2026-01-31'];
        yield 'negative weighted value' => [-1e300, '2026-01-31', '2026-01-31'];
    }

    public function testThrowsWhenOverflowingWeightedValuesOfBothSignsCancel(): void
    {
        static::expectException(WeightOverflowException::class);

        WeightedStatsService::compute(
            [self::item(1e300, '2026-01-31', '2026-01-31'), self::item(-1e300, '2026-01-31', '2026-01-31')],
            new DateTimeImmutable('2026-01-01'),
            1.0,
        );
    }

    public function testThrowsOnElementThatIsNotPeriodValue(): void
    {
        static::expectException(InvalidArgumentException::class);

        // @phpstan-ignore argument.type
        WeightedStatsService::compute([1.5], new DateTimeImmutable('2026-01-21'), 10.0);
    }

    /**
     * @return list<PeriodValue>
     */
    private static function workedExampleItems(): array
    {
        return [
            self::item(1, '2026-01-01', '2026-01-11'),
            self::item(2, '2026-01-11', '2026-01-21'),
        ];
    }

    private static function item(int|float $value, string $start, string $end): PeriodValue
    {
        return new PeriodValue($value, new DateTimeImmutable($start), new DateTimeImmutable($end));
    }
}
