<?php

declare(strict_types=1);

namespace Potato\Averages\Dto;

/**
 * Weights of a list of period values, their weighted sums and the figures built from them.
 * A ratio or mean whose divisor is 0 is null.
 */
class WeightedStats
{
    /**
     * @param array<float> $weights
     */
    public function __construct(
        private array $weights,
        private float $sumOfWeights,
        private float $weightedSumOfValues,
        private float $weightedSumOfLengths,
        private float $sumOfSquaredWeights,
    ) {
    }

    /**
     * The weight of each item, in input order.
     *
     * @return array<float>
     */
    public function weights(): array
    {
        return $this->weights;
    }

    /**
     * Σw
     */
    public function sumOfWeights(): float
    {
        return $this->sumOfWeights;
    }

    /**
     * Σ(w × value)
     */
    public function weightedSumOfValues(): float
    {
        return $this->weightedSumOfValues;
    }

    /**
     * Σ(w × length)
     */
    public function weightedSumOfLengths(): float
    {
        return $this->weightedSumOfLengths;
    }

    /**
     * Σw²
     */
    public function sumOfSquaredWeights(): float
    {
        return $this->sumOfSquaredWeights;
    }

    /**
     * Σ(w × value) ÷ Σ(w × length): a value per day.
     */
    public function ratio(): ?float
    {
        return self::divide($this->weightedSumOfValues, $this->weightedSumOfLengths);
    }

    /**
     * Σ(w × length) ÷ Σw
     */
    public function meanLength(): ?float
    {
        return self::divide($this->weightedSumOfLengths, $this->sumOfWeights);
    }

    /**
     * Σ(w × value) ÷ Σw
     */
    public function meanValue(): ?float
    {
        return self::divide($this->weightedSumOfValues, $this->sumOfWeights);
    }

    /**
     * (Σw)² ÷ Σw²: how many equally weighted items the weights are worth.
     */
    public function effectiveCount(): float
    {
        return self::divide($this->sumOfWeights ** 2, $this->sumOfSquaredWeights) ?? 0.0;
    }

    private static function divide(float $dividend, float $divisor): ?float
    {
        return $divisor === 0.0 ? null : $dividend / $divisor;
    }
}
