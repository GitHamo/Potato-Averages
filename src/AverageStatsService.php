<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeInterface;
use Potato\Averages\Collection\NumericValueCollection;
use Potato\Averages\Collection\TimePointCollection;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
use Potato\Averages\Exceptions\SizeMismatchException;

class AverageStatsService
{
    private const float AVERAGE_COUNT_THRESHOLD = 1.0;
    private const int DECIMAL_PRECISION = 10;
    private const int DIVISOR_PRECISION = 14;

    /**
     * @param array<string|int|float> $amounts
     * @param array<DateTimeInterface> $dates
     * @throws \Potato\Averages\Exceptions\SizeMismatchException
     * @throws \Potato\Averages\Exceptions\InvalidAmountException
     * @throws \Potato\Averages\Exceptions\InvalidDateException
     * @return \Potato\Averages\Dto\AverageStats
     */
    public static function mean(array $amounts, array $dates): AverageStats
    {
        if (count($amounts) !== count($dates)) {
            throw new SizeMismatchException('Size of amounts is not the same as dates.');
        }

        if (empty($amounts)) {
            return new AverageStats(
                ...array_fill(0, 5, new Average(0, 0))
            );
        }

        $numericValues = NumericValueCollection::fromArray($amounts);
        $timePoints = TimePointCollection::fromArray($dates);
        $sum = $numericValues->decimalSum();
        $oldest = $timePoints->oldest();
        $newest = $timePoints->newest();
        $interval = new PeriodInterval($oldest, $newest);
        $intervals = [
            $numericValues->count(),
            $interval->days(),
            $interval->exactWeeks(),
            $interval->exactMonths(),
            $interval->exactYears(),
        ];

        $averages = array_map(
            function (float $interval) use ($sum): Average {
                $divisor = self::calculateDivisor($interval);

                // Value uses the fractional divisor, count holds its whole units.
                return new Average(
                    self::calculateAverageValue($sum, $divisor),
                    (int) $divisor
                );
            },
            $intervals
        );

        return new AverageStats(...$averages);
    }

    /**
     * @param numeric-string $sum
     */
    private static function calculateAverageValue(string $sum, float $divisor): float
    {
        $quotient = bcdiv(
            $sum,
            number_format($divisor, self::DIVISOR_PRECISION, '.', ''),
            self::DECIMAL_PRECISION + 1
        );

        return (float) self::roundHalfUp($quotient);
    }

    /**
     * Rounds to DECIMAL_PRECISION, half away from zero: bcmath only truncates.
     *
     * @param numeric-string $number
     * @return numeric-string
     */
    private static function roundHalfUp(string $number): string
    {
        $half = '0.' . str_repeat('0', self::DECIMAL_PRECISION) . '5';

        return bccomp($number, '0', self::DECIMAL_PRECISION + 1) < 0
            ? bcsub($number, $half, self::DECIMAL_PRECISION)
            : bcadd($number, $half, self::DECIMAL_PRECISION);
    }

    /**
     * A span shorter than one unit counts as one whole unit.
     */
    private static function calculateDivisor(float $count): float
    {
        return max($count, self::AVERAGE_COUNT_THRESHOLD);
    }
}
