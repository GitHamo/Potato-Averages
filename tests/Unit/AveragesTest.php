<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Potato\Averages\Average;
use Potato\Averages\Averages;

class AveragesTest extends TestCase
{
    private Averages $model;
    private Average $count;
    private Average $daily;
    private Average $weekly;
    private Average $monthly;
    private Average $yearly;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Averages(
            $this->count = new Average(mt_rand(), mt_rand()),
            $this->daily = new Average(mt_rand(), mt_rand()),
            $this->weekly = new Average(mt_rand(), mt_rand()),
            $this->monthly = new Average(mt_rand(), mt_rand()),
            $this->yearly = new Average(mt_rand(), mt_rand()),
        );
    }

    public function testHasAccessorToCount(): void
    {
        static::assertSame(
            $this->count,
            $this->model->getByCount()
        );
    }

    public function testHasAccessorToDaily(): void
    {
        static::assertSame(
            $this->daily,
            $this->model->getByDay()
        );
    }

    public function testHasAccessorToWeekly(): void
    {
        static::assertSame(
            $this->weekly,
            $this->model->getByWeek()
        );
    }

    public function testHasAccessorToMonthly(): void
    {
        static::assertSame(
            $this->monthly,
            $this->model->getByMonth()
        );
    }

    public function testHasAccessorToYearly(): void
    {
        static::assertSame(
            $this->yearly,
            $this->model->getByYear()
        );
    }
}
