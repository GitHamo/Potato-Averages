<?php

declare(strict_types=1);

namespace Tests\Unit\Dto;

use PHPUnit\Framework\TestCase;
use Potato\Averages\Dto\Average;

class AverageTest extends TestCase
{
    private Average $model;
    private float $value;
    private int $count;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Average(
            $this->value = 1530.61,
            $this->count = 2,
        );
    }

    public function testHasAccessorToValue(): void
    {
        static::assertSame(
            $this->value,
            $this->model->value()
        );
    }

    public function testHasAccessorToCount(): void
    {
        static::assertSame(
            $this->count,
            $this->model->count()
        );
    }
}
