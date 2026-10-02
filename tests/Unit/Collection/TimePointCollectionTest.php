<?php

declare(strict_types=1);

namespace Tests\Unit\Collection;

use DateTime;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Potato\Averages\Collection\TimePointCollection;
use Potato\Averages\Exceptions\InvalidDateException;

class TimePointCollectionTest extends TestCase
{
    public function testOldestShouldReturnTheEarliestTimePoint(): void
    {
        $timePoints = [
            $expected = new DateTimeImmutable('2025-02-04 10:00:00'),
            new DateTimeImmutable('2025-02-06 10:00:00'),
            new DateTimeImmutable('2025-02-05 10:00:00'),
        ];
        $collection = TimePointCollection::fromArray($timePoints);

        $actual = $collection->oldest();

        static::assertEquals($expected, $actual);
    }

    public function testNewestShouldReturnTheLatestTimePoint(): void
    {
        $timePoints = [
            new DateTimeImmutable('2025-02-08 10:00:00'),
            $expected = new DateTimeImmutable('2025-02-09 10:00:00'),
            new DateTimeImmutable('2025-02-07 10:00:00'),
        ];
        $collection = TimePointCollection::fromArray($timePoints);

        $actual = $collection->newest();

        static::assertEquals($expected, $actual);
    }

    public function testFromArrayShouldCreateCollectionFromArrayOfTimePoints(): void
    {
        $timePoints = [
            new DateTimeImmutable('2025-02-10 10:00:00'),
            new DateTimeImmutable('2025-02-11 10:00:00'),
        ];

        $collection = TimePointCollection::fromArray($timePoints);

        static::assertCount(2, $collection);
    }

    public function testAcceptsMutableDateAndKeepsItsOwnCopy(): void
    {
        $mutable = new DateTime('2025-02-04 10:00:00');
        $collection = TimePointCollection::fromArray([$mutable]);

        $mutable->modify('+1 year');

        static::assertEquals(new DateTimeImmutable('2025-02-04 10:00:00'), $collection->oldest());
    }

    public function testOldestOfEmptyCollectionThrowsInvalidDate(): void
    {
        static::expectException(InvalidDateException::class);

        TimePointCollection::fromArray([])->oldest();
    }

    public function testNewestOfEmptyCollectionThrowsInvalidDate(): void
    {
        static::expectException(InvalidDateException::class);

        TimePointCollection::fromArray([])->newest();
    }

    public function testThrowsExceptionForInvalidDateInput(): void
    {
        static::expectException(InvalidDateException::class);

        TimePointCollection::fromArray(['invalid']);
    }
}
