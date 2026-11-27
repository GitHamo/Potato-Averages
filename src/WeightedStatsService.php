<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeImmutable;
use InvalidArgumentException;
use Potato\Averages\Dto\PeriodValue;
use Potato\Averages\Dto\WeightedStats;
use Potato\Averages\Exceptions\InvalidHalfLifeException;

class WeightedStatsService
{
    /**
     * Weights each item by its age at the reference date: exponential decay with a half-life,
     * averaged over the item's period. A null half-life weights every item 1.0.
     *
     * @param array<PeriodValue> $items
     * @throws \InvalidArgumentException when an element is not a PeriodValue
     * @throws \Potato\Averages\Exceptions\InvalidHalfLifeException
     */
    public static function compute(array $items, DateTimeImmutable $reference, ?float $halfLifeDays): WeightedStats
    {
        if ($halfLifeDays !== null && !(is_finite($halfLifeDays) && $halfLifeDays > 0)) {
            throw new InvalidHalfLifeException('Half-life must be a finite number above 0, or null for no weighting.');
        }

        self::assertPeriodValues($items);

        $weights = [];
        $sumOfWeights = 0.0;
        $weightedSumOfValues = 0.0;
        $weightedSumOfLengths = 0.0;
        $sumOfSquaredWeights = 0.0;

        foreach ($items as $item) {
            $weight = self::weight($item, $reference, $halfLifeDays);

            $weights[] = $weight;
            $sumOfWeights += $weight;
            $weightedSumOfValues += $weight * $item->value();
            $weightedSumOfLengths += $weight * $item->length();
            $sumOfSquaredWeights += $weight ** 2;
        }

        return new WeightedStats(
            $weights,
            $sumOfWeights,
            $weightedSumOfValues,
            $weightedSumOfLengths,
            $sumOfSquaredWeights,
        );
    }

    /**
     * The documented type of compute() is not enforced at runtime, so check every element.
     *
     * @param array<mixed> $items
     */
    private static function assertPeriodValues(array $items): void
    {
        foreach ($items as $item) {
            if (!$item instanceof PeriodValue) {
                throw new InvalidArgumentException('Every item must be a ' . PeriodValue::class . '.');
            }
        }
    }

    /**
     * The exact average of 0.5 ^ (age ÷ half-life) over the item's period,
     * or the value at the end date for a period of length 0.
     */
    private static function weight(PeriodValue $item, DateTimeImmutable $reference, ?float $halfLifeDays): float
    {
        if ($halfLifeDays === null) {
            return 1.0;
        }

        $endAge = CalendarDays::between($item->end(), $reference);
        $atEnd = exp(-M_LN2 * $endAge / $halfLifeDays);
        $length = $item->length();

        if ($length === 0) {
            return $atEnd;
        }

        $lengthExponent = M_LN2 * $length / $halfLifeDays;

        return $atEnd * -expm1(-$lengthExponent) / $lengthExponent;
    }
}
