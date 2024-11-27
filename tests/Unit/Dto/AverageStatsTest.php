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
            $this->count = new Average(mt_rand(), mt_rand()),
            $this->day = new Average(mt_rand(), mt_rand()),
            $this->week = new Average(mt_rand(), mt_rand()),
            $this->month = new Average(mt_rand(), mt_rand()),
            $this->year = new Average(mt_rand(), mt_rand()),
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
