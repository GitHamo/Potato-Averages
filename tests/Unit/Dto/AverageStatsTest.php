<?php

declare(strict_types=1);

namespace Tests\Unit\Dto;

use PHPUnit\Framework\TestCase;
use Potato\Averages\Dto\Average;
use Potato\Averages\Dto\AverageStats;

class AverageStatsTest extends TestCase
{
    private AverageStats $model;
    private Average $count;
    private Average $day;
    private Average $week;
    private Average $month;
    private Average $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new AverageStats(
            $this->count = new Average(1500.0, 2),
            $this->day = new Average(50.85, 59),
            $this->week = new Average(355.93, 8),
            $this->month = new Average(1500.0, 2),
            $this->year = new Average(3000.0, 1),
        );
    }

    public function testHasAccessorToCount(): void
    {
        static::assertSame(
            $this->count,
            $this->model->count()
        );
    }

    public function testHasAccessorToDay(): void
    {
        static::assertSame(
            $this->day,
            $this->model->day()
        );
    }

    public function testHasAccessorToWeek(): void
    {
        static::assertSame(
            $this->week,
            $this->model->week()
        );
    }

    public function testHasAccessorToMonth(): void
    {
        static::assertSame(
            $this->month,
            $this->model->month()
        );
    }

    public function testHasAccessorToYear(): void
    {
        static::assertSame(
            $this->year,
            $this->model->year()
        );
    }
}
