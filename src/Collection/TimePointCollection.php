<?php

declare(strict_types=1);

namespace Potato\Averages\Collection;

use ArrayIterator;
use DateTimeImmutable;
use DateTimeInterface;
use IteratorAggregate;
use Potato\Averages\Exceptions\InvalidDateException;

/**
 * @implements IteratorAggregate<array-key, DateTimeImmutable>
 */
class TimePointCollection implements IteratorAggregate
{
    /**
     * @param array<DateTimeImmutable> $timePoints
     */
    private function __construct(private array $timePoints)
    {

    }
    
    /**
     * @throws InvalidDateException
     */
    public function oldest(): DateTimeImmutable
    {
        return min($this->nonEmptyTimePoints());
    }

    /**
     * @throws InvalidDateException
     */
    public function newest(): DateTimeImmutable
    {
        return max($this->nonEmptyTimePoints());
    }

    /**
     * @return ArrayIterator<array-key, DateTimeImmutable>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->timePoints);
    }

    /**
     * @param array<mixed> $points
     */
    public static function fromArray(array $points): self
    {
        $timePoints = array_map(fn($point): DateTimeImmutable => self::validatePoint($point), $points);

        return new self($timePoints);
    }

    private static function validatePoint(mixed $point): DateTimeImmutable
    {
        if (!$point instanceof DateTimeInterface) {
            throw new InvalidDateException("Date must be a DateTimeInterface instance.");
        }

        return DateTimeImmutable::createFromInterface($point);
    }

    /**
     * @return non-empty-array<DateTimeImmutable>
     */
    private function nonEmptyTimePoints(): array
    {
        if ($this->timePoints === []) {
            throw new InvalidDateException("Collection has no dates.");
        }

        return $this->timePoints;
    }
}
