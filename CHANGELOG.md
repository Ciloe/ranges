# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-16

### Added
- PHP 8.6 support: it is now tested in the CI matrix (8.3 to 8.6)

### Changed
- PHPStan upgraded from 1.12 to 2.x, and the analysis level raised from 9 to 10 (the maximum)
- `BigIntRange` bounds, step and lengths are now typed as `numeric-string` for static analysis
- `RangeInterface::length()` is documented as returning `int|numeric-string|null` (it was wrongly documented as returning a bound value)
- `thecodingmachine/safe` bumped to 3.5
- Dev dependencies upgraded: PHPUnit 11 → 12, PHP_CodeSniffer 3 → 4, Easy Coding Standard 12 → 13 (`ecs.php` migrated to the `ECSConfig::configure()` fluent API). PHPUnit 13 is not used yet, as it requires PHP 8.4

### Fixed
- The CI did not declare the `bcmath` extension required by `BigIntRange`
- `squizlabs/php_codesniffer` dev dependency bumped to 3.13.6 (CVE-2026-67434)
- GitHub Actions bumped to `actions/checkout@v7` and `actions/cache@v6`
- `CONTRIBUTING.md` listed outdated PHP versions for the CI (8.3 and 8.4)

## [1.1.0] - 2026-09-03

### Added
- `RangeCollection` class: an immutable collection of same-type, same-step ranges with `merge()` (normalize into disjoint ranges), `gaps()` (free slots), `contains()` and `totalLength()`
- Position predicates on all range types: `containsRange()`, `isBefore()`, `isAfter()`, `isAdjacent()`
- Set operations on all range types: `difference()` (subtract a range, up to two parts remain) and `gap()` (the range between two disjoint ranges)
- Value helpers on all range types: `clamp()`, `random()`, `expand()` and `shrink()`
- `iterate()`: a lazy Generator counterpart to `generateSeries()` that handles huge or upper-unbounded ranges in constant memory
- `chunk(int $count)`: splits a range into consecutive sub-ranges of at most `$count` values, for batch processing
- `DateRange::fromMonth()`, `DateRange::fromYear()` and `DateRange::fromWeek()` factories
- Documentation for RangeCollection (`doc/RangeCollection.md`) and for the new methods in every class documentation

## [1.0.0] - 2026-09-03

### Added
- `TimeRange` class for working with time-of-day ranges (comparisons ignore the date part)
- Documentation for TimeRange (`doc/TimeRange.md`) and a TimeRange section in the README

### Changed
- **Breaking:** PHP 8.3 or higher is now required (previously 8.2); PHP 8.2 has been removed from the CI matrix
- **Breaking:** exclusive bounds are now shifted by one step instead of 1 in `IntRange` and `BigIntRange`, aligning them with `DateRange` and `TimeRange` (e.g. `(0,20)` with step 5 has effective bounds 5 and 15)
- **Breaking:** `union()` and `intersection()` now produce exclusive infinite bounds, so their string representation can always be parsed back with `fromString()`
- **Breaking:** `generateSeries()` no longer throws when the step is larger than the range span; it returns the partial series (e.g. `[1,5]` with step 10 yields `[1]`), consistent with `length()`
- `IntRange::union()` and `IntRange::intersection()` now propagate the common step instead of resetting it to 1
- `DateRange` steps are measured against a fixed reference date, making `length()`, `union()`, `intersection()` and `equals()` deterministic for monthly/yearly steps regardless of the current date

### Fixed
- `TimeRange::length()` and `BigIntRange::length()` returned a wrong count when the span was not a multiple of the step
- `TimeRange::generateSeries()` looped forever (until memory exhaustion) when the step crossed midnight without exceeding the upper bound
- `DateRange` and `TimeRange` accepted zero or negative/inverted steps, leading to division by zero in `length()` and infinite loops in `generateSeries()`; they now throw `InvalidDateIntervalException` / `InvalidTimeIntervalException`
- `DateRange::contains()` compared full timestamps: a value with a time component on the upper bound day was wrongly rejected; comparisons now use the date only
- `DateRange::fromString()` and `TimeRange::fromString()` leaked a raw `DateMalformedStringException` for impossible values matching the pattern (e.g. `2025-13-45`, `25:99:99`); they now throw `InvalidArgumentException`
- `IntRange::generateSeries()` could leak an uncaught `ValueError` from the native `range()` function

### Removed
- **Breaking:** `InvalidStepToGenerateSeriesException` (no longer thrown anywhere)

## [0.0.2] - 2025-06-11

### Added
- `DateRange` class for working with date ranges
- Support for date range operations:
  - Creating date ranges with inclusive/exclusive bounds
  - Checking if a date is contained in a range
  - Checking if date ranges overlap
  - Calculating date range length
  - Creating unions and intersections of date ranges
  - Generating series of dates within a range
  - Comparing date ranges for equality
  - Splitting date ranges at specific points
  - Shifting date ranges by time intervals
- Custom step intervals (days, weeks, months, etc.) for date ranges
- Documentation for DateRange

## [0.0.1] - 2025-06-04

### Added
- Initial release of the Ranges library
- `RangeInterface` defining the common API for all range types
- `IntRange` class for working with integer ranges
- `BigIntRange` class for working with arbitrary precision integer ranges
- Support for range operations:
  - Creating ranges with inclusive/exclusive bounds
  - Checking if a value is contained in a range
  - Checking if ranges overlap
  - Calculating range length
  - Creating unions and intersections of ranges
  - Generating series of values within a range
  - Comparing ranges for equality
  - Splitting ranges at specific points
  - Shifting and scaling ranges
- Comprehensive exception handling
- Full test coverage
- Documentation for all range types
