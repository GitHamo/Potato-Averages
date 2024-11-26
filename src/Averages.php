<?php

declare(strict_types=1);

namespace Potato\Averages;

final readonly class Averages
{
    public function __construct(
        private Average $count,
        private Average $daily,
        private Average $weekly,
        private Average $monthly,
        private Average $yearly
    ) {
    }

    public function getByCount(): Average
    {
        return $this->count;
    }

    public function getByDay(): Average
    {
        return $this->daily;
    }

    public function getByWeek(): Average
    {
        return $this->weekly;
    }

    public function getByMonth(): Average
    {
        return $this->monthly;
    }

    public function getByYear(): Average
    {
        return $this->yearly;
    }
}
