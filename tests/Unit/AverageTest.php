<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Potato\Averages\Average;

class AverageTest extends TestCase
{
    private Average $model;
    private float $valueProperty;
    private int $countProperty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Average(
            $this->valueProperty = mt_rand(),
            $this->countProperty = mt_rand(),
        );
    }

    public function testHasAccessorToValueProperty(): void
    {
        static::assertSame(
            $this->valueProperty,
            $this->model->value
        );
    }

    public function testHasAccessorToCountProperty(): void
    {
        static::assertSame(
            $this->countProperty,
            $this->model->count
        );
    }
}
