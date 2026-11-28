# potato/averages

Calculates the average of a list of amounts per record, per day, per week, per month and per year, and weighted figures for values that cover periods, with recent periods counting more.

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

## Weighted by age

`WeightedStatsService::compute()` weights values that each cover a period, so that recent periods count more than old ones. The weight falls with age by exponential decay: a period one half-life older counts half as much. With no half-life, every weight is 1.0 and every figure equals the plain, unweighted one.

```php
use Potato\Averages\Dto\PeriodValue;
use Potato\Averages\WeightedStatsService;

$stats = WeightedStatsService::compute(
    [
        new PeriodValue(1, new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-01-11')),
        new PeriodValue(2, new DateTimeImmutable('2026-01-11'), new DateTimeImmutable('2026-01-21')),
    ],
    new DateTimeImmutable('2026-01-21'), // reference date: age 0
    10.0,                                // half-life in days, or null for no weighting
);

$stats->weights();        // [0.360674, 0.721348]
$stats->ratio();          // 0.1666667: weighted value per day
$stats->meanLength();     // 10.0
$stats->meanValue();      // 1.6666667
$stats->effectiveCount(); // 1.8
```

### `PeriodValue`

A value (integer, float or numeric string; negative and 0 allowed) with a start and an end date. Its `length()` is the number of calendar days from the start to the end, so 2026-01-01 to 2026-01-11 is 10 days and a period within one day is 0. Unlike the span of `mean()`, the end day is not counted.

Days are counted between calendar dates, each date read in its own offset, so a daylight saving change does not make a period a day short or long. The same rule gives the age of a date: the days from that date to the reference date, negative for a date after it.

### The weight

With half-life `h`, the weight of a period is the exact average of `0.5 ^ (age ÷ h)` over the period:

```
w = 0.5 ^ (age_end ÷ h) × (1 − 0.5 ^ (length ÷ h)) × h ÷ (ln 2 × length)
```

where `age_end` is the age of the end date. A period of length 0 gets the weight at its date, `0.5 ^ (age_end ÷ h)`. Averaging over the period keeps a long period from looking as recent as its end date.

In the example above, the first period runs from age 20 to age 10 and the second from age 10 to age 0. Their weights are 0.25 ÷ ln 2 and 0.5 ÷ ln 2: the newer period counts twice as much.

Moving the reference date multiplies every weight by the same factor, so it changes the sums but not the ratio, the means or the effective count.

### `WeightedStats`

| Getter | Value |
|---|---|
| `weights()` | The weight of each item, in input order. |
| `sumOfWeights()` | Σw |
| `weightedSumOfValues()` | Σ(w × value) |
| `weightedSumOfLengths()` | Σ(w × length) |
| `sumOfSquaredWeights()` | Σw² |
| `ratio()` | Σ(w × value) ÷ Σ(w × length): a value per day. |
| `meanLength()` | Σ(w × length) ÷ Σw |
| `meanValue()` | Σ(w × value) ÷ Σw |
| `effectiveCount()` | (Σw)² ÷ Σw²: how many equally weighted items the weights are worth. |

A ratio or mean whose divisor is 0 is `null`; `effectiveCount()` is then 0.0. An empty list gives no weights, sums of 0.0, `null` ratio and means, and an effective count of 0.0. Very small weights may round to 0.0.

### Errors

| Exception | When |
|---|---|
| `InvalidAmountException` | A value is not numeric, or is infinite or NaN. |
| `InvalidPeriodException` | The end of a period is before its start. |
| `InvalidHalfLifeException` | The half-life is 0, below 0, infinite or NaN. Pass `null` for no weighting. |
| `WeightOverflowException` | A weight or weighted sum is too large for a float: an item ends too long after the reference date for the half-life (with half-life 1, about 500 days or more). |
| `InvalidArgumentException` | An item is not a `PeriodValue`. |

All extend `InvalidArgumentException`.

## Development

```bash
composer test     # PHPUnit
composer analyse  # PHPStan
composer check    # both
```
