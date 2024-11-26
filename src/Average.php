<?php

declare(strict_types=1);

namespace Potato\Averages;

final readonly class Average
{
    public function __construct(
        public float $value,
        public int $count,
    ) {
    }
}
