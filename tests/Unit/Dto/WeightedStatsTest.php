<?php

declare(strict_types=1);

namespace Tests\Unit\Dto;

use PHPUnit\Framework\TestCase;
use Potato\Averages\Dto\WeightedStats;

class WeightedStatsTest extends TestCase
{
    public function testHasAccessorsToWeightsAndSums(): void
    {
        $model = new WeightedStats(
            weights: [0.5, 1.5],
            sumOfWeights: 2.0,
            weightedSumOfValues: 3.0,
            weightedSumOfLengths: 20.0,
            sumOfSquaredWeights: 2.5,
        );

        static::assertSame([0.5, 1.5], $model->weights());
        static::assertSame(2.0, $model->sumOfWeights());
        static::assertSame(3.0, $model->weightedSumOfValues());
        static::assertSame(20.0, $model->weightedSumOfLengths());
        static::assertSame(2.5, $model->sumOfSquaredWeights());
    }

    public function testDerivesRatioAndMeansFromSums(): void
    {
        $model = new WeightedStats(
            weights: [0.5, 1.5],
            sumOfWeights: 2.0,
            weightedSumOfValues: 3.0,
            weightedSumOfLengths: 20.0,
            sumOfSquaredWeights: 2.5,
        );

        static::assertSame(0.15, $model->ratio());
        static::assertSame(10.0, $model->meanLength());
        static::assertSame(1.5, $model->meanValue());
        static::assertSame(1.6, $model->effectiveCount());
    }

    public function testRatioIsNullWhenWeightedSumOfLengthsIsZero(): void
    {
        $model = new WeightedStats(
            weights: [1.0],
            sumOfWeights: 1.0,
            weightedSumOfValues: 4.0,
            weightedSumOfLengths: 0.0,
            sumOfSquaredWeights: 1.0,
        );

        static::assertNull($model->ratio());
        static::assertSame(0.0, $model->meanLength());
        static::assertSame(4.0, $model->meanValue());
    }

    public function testMeansAreNullAndEffectiveCountZeroWhenWeightsSumToZero(): void
    {
        $model = new WeightedStats(
            weights: [0.0],
            sumOfWeights: 0.0,
            weightedSumOfValues: 0.0,
            weightedSumOfLengths: 0.0,
            sumOfSquaredWeights: 0.0,
        );

        static::assertNull($model->ratio());
        static::assertNull($model->meanLength());
        static::assertNull($model->meanValue());
        static::assertSame(0.0, $model->effectiveCount());
    }
}
