<?php

declare(strict_types=1);

namespace Potato\Averages;

use DateTimeImmutable;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;
use Potato\Averages\Exceptions\InvalidAmountException;
use Potato\Averages\Exceptions\InvalidDateException;
use Potato\Averages\Exceptions\SizeMismatchException;

class AverageStatsService
{
    private const float AVERAGE_COUNT_THRESHOLD = 1.0;
    private const float AVERAGE_COUNT_DEFAULT = 1.0;

    /**
     * @param array<string|int|float> $amounts
     * @param array<DateTimeImmutable> $dates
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

        if (!empty(
            array_filter($amounts, fn (mixed $amount): bool => !is_numeric($amount))
        )) {
            throw new InvalidAmountException("Not all amounts are numeric.");
        }

        if (!empty(
            array_filter($dates, fn (mixed $date): bool => !$date instanceof DateTimeImmutable)
        )) {
            throw new InvalidDateException("Not all dates are of type: 'DatetimeImmutable'");
        }

        if (empty($amounts)) {
            return new AverageStats(
                ...array_fill(0, 5, new Average(0, 0))
            );
        }

        $amounts = array_map('floatval', $amounts);
        $sum = array_sum($amounts);
        $calculateAverage = fn (float $count): float => $sum / $count;
        $calculateAverageCount = fn (float $count): float => $count < self::AVERAGE_COUNT_THRESHOLD ? self::AVERAGE_COUNT_DEFAULT : $count;

        $oldest = min($dates);
        $newest = max($dates);
        $interval = new PeriodInterval($oldest, $newest);

        $intervals = [
            count($amounts),
            $interval->days(),
            $interval->weeks(),
            $interval->months(),
            $interval->years(),
        ];

        $averages = array_map(function (float $interval) use ($calculateAverage, $calculateAverageCount): Average {
            $count = $calculateAverageCount($interval);

            return new Average(
                $calculateAverage($count),
                intval($count)
            );
        }, $intervals);

        return new AverageStats(...$averages);
    }
}
