<?php

declare(strict_types=1);

namespace Potato\Averages\Collection;

use ArrayIterator;
use DateTimeImmutable;
use IteratorAggregate;
use Potato\Averages\Exceptions\InvalidDateException;

class TimePointCollection implements IteratorAggregate
{
    /**
     * @param array<DateTimeImmutable> $timePoints
     */
    private function __construct(private array $timePoints)
    {

    }
    
    public function oldest(): DateTimeImmutable
    {
        return min($this->timePoints);
    }

    public function newest(): DateTimeImmutable
    {
        return max($this->timePoints);
    }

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
        if (!$point instanceof DateTimeImmutable) {
            throw new InvalidDateException("Date must be a DateTimeImmutable instance.");
        }

        return $point;
    }
}
