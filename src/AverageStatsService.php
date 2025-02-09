<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeImmutable;
use Potato\Averages\Collection\NumericValueCollection;
use Potato\Averages\Collection\TimePointCollection;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
use Potato\Averages\Exceptions\SizeMismatchException;

class AverageStatsService
{
    private const float AVERAGE_COUNT_THRESHOLD = 1.0;
    private const int DECIMAL_PRECISION = 10;

    /**
     * @param array<string|int|float> $amounts
     * @param array<DateTimeImmutable> $dates
     * @throws \Potato\Averages\Exceptions\SizeMismatchException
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
        $sum = $numericValues->sum();
        $oldest = $timePoints->oldest();
        $newest = $timePoints->newest();
        $interval = new PeriodInterval($oldest, $newest);
        $intervals = [
            $numericValues->count(),
            $interval->days(),
            $interval->weeks(),
            $interval->months(),
            $interval->years(),
        ];

        $averages = array_map(
            function (float $interval) use ($sum): Average {
                $validCount = self::calculateValidCount($interval);
                return new Average(
                    self::calculateAverageValue($sum, $interval),
                    $validCount
                );
            },
            $intervals
        );

        return new AverageStats(...$averages);
    }

    private static function calculateAverageValue(float $sum, float $count): float
    {
        $validCount = self::calculateValidCount($count);

        if ($validCount === 0) {
            return 0.0; // Avoid division by zero
        }

        return (float) bcadd(bcdiv((string) $sum, (string) $validCount, self::DECIMAL_PRECISION), '0', self::DECIMAL_PRECISION);
    }

    private static function calculateValidCount(float $count): int
    {
        return (int) max($count, self::AVERAGE_COUNT_THRESHOLD);
    }
}
