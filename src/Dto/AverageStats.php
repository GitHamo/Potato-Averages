<?php

declare(strict_types=1);

namespace Potato\Averages\Dto;

class AverageStats
{
    public function __construct(
        private Average $count,
        private Average $day,
        private Average $week,
        private Average $month,
        private Average $year
    ) {
    }

    public function count(): Average
    {
        return $this->count;
    }

    public function day(): Average
    {
        return $this->day;
    }

    public function week(): Average
    {
        return $this->week;
    }

    public function month(): Average
    {
        return $this->month;
    }

    public function year(): Average
    {
        return $this->year;
    }
}
