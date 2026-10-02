# potato/averages

Calculates the average of a list of amounts per record, per day, per week, per month and per year.

Requires PHP 8.3 or later and the `bcmath` extension.

## Usage

```php
use Potato\Averages\AverageStatsService;

$stats = AverageStatsService::mean(
    [1000, '2000.50', 12.75],
    [
        new DateTimeImmutable('2025-01-01'),
        new DateTimeImmutable('2025-01-20'),
        new DateTimeImmutable('2025-02-28'),
    ],
);

$stats->count()->value(); // average per record
$stats->day()->value();   // average per day
$stats->week()->value();  // average per week
$stats->month()->value(); // average per month
$stats->year()->value();  // average per year
```

Amounts are integers, floats or numeric strings. Pass large or exact amounts as strings: a string keeps every digit, a float keeps about 15.

Dates are any `DateTimeInterface`. The two arrays must have the same size; the amounts and the dates are not paired, only the oldest and the newest date are used.

## How the averages are calculated

Each average is the sum of the amounts divided by the length of the span between the oldest and the newest date, measured in that unit.

- **The span counts both end days.** 2025-01-01 to 2025-01-01 is one day; 2025-01-01 to 2025-01-02 is two.
- **Calendar dates are compared, not timestamps.** The time of day is ignored. The newest date is read in the timezone of the oldest.
- **A week is 7 days.**
- **Months and years follow the calendar.** The length is the number of whole calendar months (or years) plus the remaining days as a fraction of the month (or year) they fall in. 2025-02-01 to 2025-02-28 is exactly 1 month. 2025-01-01 to 2025-12-31 is exactly 12 months and exactly 1 year, and so is the leap year 2024.
- **A span shorter than one unit counts as one whole unit.** A single record, or several records on the same day, give day = week = month = year = the total.
- **The divisor is not rounded.** 2025-01-01 to 2025-02-27 is 1 + 27/28 months, so a total of 3000 gives 1527.27 per month.
- **The result is rounded half up to 10 decimals.**

An empty input returns zero for every average.

### `Average::count()`

`Average::count()` is the number of whole units in the divisor, rounded down, and at least 1 for a non-empty input. The value is divided by the fractional length, so `value() * count()` is not the total.

## Errors

| Exception | When |
|---|---|
| `SizeMismatchException` | The amounts and the dates have different sizes. |
| `InvalidAmountException` | An amount is not numeric, or is infinite or NaN. |
| `InvalidDateException` | A date is not a `DateTimeInterface`. |

All three extend `InvalidArgumentException`.

## `PeriodInterval`

`PeriodInterval` gives the length of the span between two dates. `days()`, `weeks()`, `months()` and `years()` are rounded to two decimals, for display. `exactWeeks()`, `exactMonths()` and `exactYears()` are not rounded, for calculation. If the second date is before the first, the lengths are negative.

## Development

```bash
composer test     # PHPUnit
composer analyse  # PHPStan
composer check    # both
```
