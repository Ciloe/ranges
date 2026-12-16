<?php

declare(strict_types=1);

namespace Ciloe\Ranges;

use Ciloe\Ranges\Exception\CantGenerateSeriesBecauseTheArrayIsTooLarge;
use Ciloe\Ranges\Exception\InvalidBoundException;
use Ciloe\Ranges\Exception\InvalidInfiniteBoundException;
use Exception;
use Generator;
use InvalidArgumentException;
use Override;

/**
 * @implements RangeInterface<string, string>
 */
readonly class BigIntRange implements RangeInterface
{
    /**
     * @var numeric-string|null
     */
    public ?string $lower;

    /**
     * @var numeric-string|null
     */
    public ?string $upper;

    /**
     * @var numeric-string
     */
    public string $step;

    public function __construct(
        ?string $lower = null,
        ?string $upper = null,
        public string $lowerBound = '(',
        public string $upperBound = ')',
        string $step = '1',
    ) {
        if ($lower !== null && ! is_numeric($lower)) {
            throw new InvalidArgumentException('Lower bound must be a valid numeric string');
        }
        if ($upper !== null && ! is_numeric($upper)) {
            throw new InvalidArgumentException('Upper bound must be a valid numeric string');
        }
        if (! is_numeric($step)) {
            throw new InvalidArgumentException('Step must be a valid numeric string');
        }
        if (bccomp($step, '0') <= 0) {
            throw new InvalidArgumentException('Step must be positive');
        }

        $this->lower = $lower;
        $this->upper = $upper;
        $this->step = $step;
    }

    #[Override]
    public function __toString(): string
    {
        $lowerValue = $this->lower === null ? '' : $this->lower;
        $upperValue = $this->upper === null ? '' : $this->upper;

        return $this->lowerBound . $lowerValue . ',' . $upperValue . $this->upperBound;
    }

    #[Override]
    public static function fromString(string $range): self
    {
        if (! preg_match('/^(\[|\()(-?\d+|null)?,(-?\d+|null)?(\]|\))$/', $range, $matches)) {
            throw new InvalidArgumentException('Invalid range format');
        }

        [, $lowerBound, $lowerStr, $upperStr, $upperBound] = $matches;
        $lower = $lowerStr === 'null' || $lowerStr === '' ? null : $lowerStr;
        $upper = $upperStr === 'null' || $upperStr === '' ? null : $upperStr;

        if (($lower === null && $lowerBound === '[') || ($upper === null && $upperBound === ']')) {
            throw new InvalidInfiniteBoundException();
        }

        $range = new self($lower, $upper, $lowerBound, $upperBound);

        if (! $range->isBoundsValid()) {
            throw new InvalidBoundException();
        }

        return $range;
    }

    #[Override]
    public function isEmpty(): bool
    {
        return $this->lower === $this->upper &&
            $this->lowerBound === '(' && $this->upperBound === ')' &&
            $this->lower !== null;
    }

    #[Override]
    public function isBoundsValid(): bool
    {
        $lowerValue = $this->getLowerBoundValue();
        $upperValue = $this->getUpperBoundValue();

        if ($lowerValue === null || $upperValue === null) {
            return true;
        }

        return bccomp($lowerValue, $upperValue) <= 0;
    }

    /**
     * @return numeric-string|null
     */
    #[Override]
    public function getLowerBoundValue(): ?string
    {
        if ($this->lower === null) {
            return null;
        }

        return $this->lowerBound === '[' ? $this->lower : bcadd($this->lower, $this->getStep());
    }

    /**
     * @return numeric-string|null
     */
    #[Override]
    public function getUpperBoundValue(): ?string
    {
        if ($this->upper === null) {
            return null;
        }

        return $this->upperBound === ']' ? $this->upper : bcsub($this->upper, $this->getStep());
    }

    /**
     * @param string $value
     */
    #[Override]
    public function contains(mixed $value): bool
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Value must be a valid numeric string');
        }

        if ($this->isEmpty()) {
            return false;
        }

        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        $lowerCheck = $lower === null || bccomp($value, $lower) >= 0;
        $upperCheck = $upper === null || bccomp($value, $upper) <= 0;

        return $lowerCheck && $upperCheck;
    }

    #[Override]
    public function overlap(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if ($this->isEmpty() || $range->isEmpty()) {
            return false;
        }

        $a1 = $this->getLowerBoundValue();
        $a2 = $this->getUpperBoundValue();
        $b1 = $range->getLowerBoundValue();
        $b2 = $range->getUpperBoundValue();

        if ($a1 === null && $a2 === null) {
            return true;
        }
        if ($b1 === null && $b2 === null) {
            return true;
        }
        if ($a1 === null && $b2 === null) {
            return true;
        }
        if ($a2 === null && $b1 === null) {
            return true;
        }
        if ($a1 === null && $b1 === null) {
            return true;
        }
        if ($a2 === null && $b2 === null) {
            return true;
        }

        if ($a1 === null) {
            return bccomp($a2, $b1) >= 0;
        }
        if ($a2 === null) {
            return bccomp($b2, $a1) >= 0;
        }
        if ($b1 === null) {
            return bccomp($b2, $a1) >= 0;
        }
        if ($b2 === null) {
            return bccomp($a2, $b1) >= 0;
        }

        return bccomp($a2, $b1) >= 0 && bccomp($b2, $a1) >= 0;
    }

    /**
     * @return numeric-string|null
     */
    #[Override]
    public function length(): ?string
    {
        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        if ($lower === null || $upper === null) {
            return null;
        }

        if (bccomp($lower, $upper) > 0) {
            return '0';
        }

        $diff = bcsub($upper, $lower);

        return bcadd(bcdiv($diff, $this->getStep(), 0), '1');
    }

    #[Override]
    public function union(RangeInterface $range): ?self
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if (bccomp($this->getStep(), $range->getStep()) !== 0) {
            return null;
        }

        $thisLower = $this->getLowerBoundValue();
        $rangeLower = $range->getLowerBoundValue();
        $thisUpper = $this->getUpperBoundValue();
        $rangeUpper = $range->getUpperBoundValue();

        if ($thisLower === null || $rangeLower === null) {
            $lower = null;
        } else {
            $lower = bccomp($thisLower, $rangeLower) <= 0 ? $thisLower : $rangeLower;
        }

        if ($thisUpper === null || $rangeUpper === null) {
            $upper = null;
        } else {
            $upper = bccomp($thisUpper, $rangeUpper) >= 0 ? $thisUpper : $rangeUpper;
        }

        return new self($lower, $upper, $lower === null ? '(' : '[', $upper === null ? ')' : ']', $this->getStep());
    }

    #[Override]
    public function intersection(RangeInterface $range): ?self
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if (bccomp($this->getStep(), $range->getStep()) !== 0) {
            return null;
        }

        $thisLower = $this->getLowerBoundValue();
        $rangeLower = $range->getLowerBoundValue();
        $thisUpper = $this->getUpperBoundValue();
        $rangeUpper = $range->getUpperBoundValue();

        if ($thisLower === null) {
            $lower = $rangeLower;
        } elseif ($rangeLower === null) {
            $lower = $thisLower;
        } else {
            $lower = bccomp($thisLower, $rangeLower) >= 0 ? $thisLower : $rangeLower;
        }

        if ($thisUpper === null) {
            $upper = $rangeUpper;
        } elseif ($rangeUpper === null) {
            $upper = $thisUpper;
        } else {
            $upper = bccomp($thisUpper, $rangeUpper) <= 0 ? $thisUpper : $rangeUpper;
        }

        if ($lower !== null && $upper !== null && bccomp($lower, $upper) > 0) {
            return null;
        }

        return new self($lower, $upper, $lower === null ? '(' : '[', $upper === null ? ')' : ']', $this->getStep());
    }

    #[Override]
    public function containsRange(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if ($range->isEmpty()) {
            return true;
        }

        if ($this->isEmpty()) {
            return false;
        }

        $thisLower = $this->getLowerBoundValue();
        $thisUpper = $this->getUpperBoundValue();
        $rangeLower = $range->getLowerBoundValue();
        $rangeUpper = $range->getUpperBoundValue();

        $lowerCheck = $thisLower === null || ($rangeLower !== null && bccomp($rangeLower, $thisLower) >= 0);
        $upperCheck = $thisUpper === null || ($rangeUpper !== null && bccomp($rangeUpper, $thisUpper) <= 0);

        return $lowerCheck && $upperCheck;
    }

    #[Override]
    public function isBefore(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if ($this->isEmpty() || $range->isEmpty()) {
            return false;
        }

        $upper = $this->getUpperBoundValue();
        $lower = $range->getLowerBoundValue();

        return $upper !== null && $lower !== null && bccomp($upper, $lower) < 0;
    }

    #[Override]
    public function isAfter(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        return $range->isBefore($this);
    }

    #[Override]
    public function isAdjacent(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if (bccomp($this->getStep(), $range->getStep()) !== 0) {
            return false;
        }

        if ($this->isEmpty() || $range->isEmpty()) {
            return false;
        }

        $thisLower = $this->getLowerBoundValue();
        $thisUpper = $this->getUpperBoundValue();
        $rangeLower = $range->getLowerBoundValue();
        $rangeUpper = $range->getUpperBoundValue();

        $touchesRight = $thisUpper !== null && $rangeLower !== null &&
            bccomp(bcadd($thisUpper, $this->getStep()), $rangeLower) === 0;
        $touchesLeft = $rangeUpper !== null && $thisLower !== null &&
            bccomp(bcadd($rangeUpper, $this->getStep()), $thisLower) === 0;

        return $touchesRight || $touchesLeft;
    }

    /**
     * @return array<BigIntRange>|null
     */
    #[Override]
    public function difference(RangeInterface $range): ?array
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if (bccomp($this->getStep(), $range->getStep()) !== 0) {
            return null;
        }

        if ($this->isEmpty()) {
            return [];
        }

        if ($range->isEmpty() || ! $this->overlap($range)) {
            return [$this->clone()];
        }

        $thisLower = $this->getLowerBoundValue();
        $thisUpper = $this->getUpperBoundValue();
        $rangeLower = $range->getLowerBoundValue();
        $rangeUpper = $range->getUpperBoundValue();

        $parts = [];

        if ($rangeLower !== null && ($thisLower === null || bccomp($thisLower, $rangeLower) < 0)) {
            $parts[] = new self(
                $thisLower,
                bcsub($rangeLower, $this->getStep()),
                $thisLower === null ? '(' : '[',
                ']',
                $this->getStep()
            );
        }

        if ($rangeUpper !== null && ($thisUpper === null || bccomp($thisUpper, $rangeUpper) > 0)) {
            $parts[] = new self(
                bcadd($rangeUpper, $this->getStep()),
                $thisUpper,
                '[',
                $thisUpper === null ? ')' : ']',
                $this->getStep()
            );
        }

        return $parts;
    }

    #[Override]
    public function gap(RangeInterface $range): ?self
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        if (bccomp($this->getStep(), $range->getStep()) !== 0) {
            return null;
        }

        if ($this->overlap($range) || $this->isAdjacent($range)) {
            return null;
        }

        if ($this->isBefore($range)) {
            [$left, $right] = [$this, $range];
        } elseif ($range->isBefore($this)) {
            [$left, $right] = [$range, $this];
        } else {
            return null;
        }

        $leftUpper = $left->getUpperBoundValue();
        $rightLower = $right->getLowerBoundValue();

        if ($leftUpper === null || $rightLower === null) {
            return null;
        }

        return new self(
            bcadd($leftUpper, $this->getStep()),
            bcsub($rightLower, $this->getStep()),
            '[',
            ']',
            $this->getStep()
        );
    }

    /**
     * @return string[]
     */
    #[Override]
    public function generateSeries(): array
    {
        if ($this->isEmpty()) {
            return [];
        }

        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        if ($lower === null || $upper === null) {
            throw new CantGenerateSeriesBecauseTheArrayIsTooLarge();
        }

        if (bccomp($lower, $upper) > 0) {
            return [];
        }

        $series = [];

        try {
            $current = $lower;

            while (bccomp($current, $upper) <= 0) {
                $series[] = $current;
                $current = bcadd($current, $this->getStep());

                if (count($series) > 1000000) {
                    throw new CantGenerateSeriesBecauseTheArrayIsTooLarge();
                }
            }

            return $series;
        } catch (Exception $e) {
            throw new CantGenerateSeriesBecauseTheArrayIsTooLarge($e);
        }
    }

    /**
     * @param string $value
     */
    #[Override]
    public function clamp(mixed $value): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Value must be a valid numeric string');
        }

        if ($this->isEmpty()) {
            throw new InvalidArgumentException('Cannot clamp a value on an empty range');
        }

        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        if ($lower !== null && bccomp($value, $lower) < 0) {
            return $lower;
        }

        if ($upper !== null && bccomp($value, $upper) > 0) {
            return $upper;
        }

        return $value;
    }

    /**
     * @param string $amount
     */
    #[Override]
    public function expand(mixed $amount): self
    {
        $this->validateAmount($amount);

        return new self(
            $this->lower === null ? null : bcsub($this->lower, $amount),
            $this->upper === null ? null : bcadd($this->upper, $amount),
            $this->lowerBound,
            $this->upperBound,
            $this->getStep()
        );
    }

    /**
     * @param string $amount
     */
    #[Override]
    public function shrink(mixed $amount): self
    {
        $this->validateAmount($amount);

        $shrunk = new self(
            $this->lower === null ? null : bcadd($this->lower, $amount),
            $this->upper === null ? null : bcsub($this->upper, $amount),
            $this->lowerBound,
            $this->upperBound,
            $this->getStep()
        );

        if (! $shrunk->isBoundsValid()) {
            throw new InvalidBoundException();
        }

        return $shrunk;
    }

    #[Override]
    public function random(): string
    {
        if ($this->isEmpty()) {
            throw new InvalidArgumentException('Cannot pick a random value from an empty range');
        }

        $lower = $this->getLowerBoundValue();
        $count = $this->length();

        if ($lower === null || $count === null) {
            throw new InvalidArgumentException('Cannot pick a random value from an infinite range');
        }

        if (bccomp($count, (string) PHP_INT_MAX) > 0) {
            throw new InvalidArgumentException('Range is too large to pick a random value from');
        }

        $index = random_int(0, (int) $count - 1);

        return bcadd($lower, bcmul((string) $index, $this->getStep()));
    }

    /**
     * The generator never stops when the upper bound is infinite.
     *
     * @return Generator<int, string>
     */
    #[Override]
    public function iterate(): Generator
    {
        if (! $this->isEmpty() && $this->getLowerBoundValue() === null) {
            throw new InvalidArgumentException('Cannot iterate over a range with an infinite lower bound');
        }

        return $this->iterateValues();
    }

    /**
     * @return array<BigIntRange>
     */
    #[Override]
    public function chunk(int $count): array
    {
        if ($count <= 0) {
            throw new InvalidArgumentException('Chunk size must be positive');
        }

        if ($this->isEmpty()) {
            return [];
        }

        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        if ($lower === null || $upper === null) {
            throw new InvalidArgumentException('Cannot chunk a range with an infinite bound');
        }

        $chunkSpan = bcmul((string) ($count - 1), $this->getStep());
        $chunks = [];
        $start = $lower;

        while (bccomp($start, $upper) <= 0) {
            $candidate = bcadd($start, $chunkSpan);
            $end = bccomp($candidate, $upper) > 0 ? $upper : $candidate;
            $chunks[] = new self($start, $end, '[', ']', $this->getStep());
            $start = bcadd($end, $this->getStep());
        }

        return $chunks;
    }

    #[Override]
    public function equals(RangeInterface $range): bool
    {
        if (! $range instanceof self) {
            throw new InvalidArgumentException('Range must be an instance of BigIntRange');
        }

        return $this->getLowerBoundValue() === $range->getLowerBoundValue() &&
               $this->getUpperBoundValue() === $range->getUpperBoundValue() &&
               $this->getStep() === $range->getStep();
    }

    /**
     * @param string $point
     * @return array<BigIntRange>
     */
    #[Override]
    public function split($point): array
    {
        if (! is_numeric($point)) {
            throw new InvalidArgumentException('Split point must be a valid numeric string');
        }

        if (! $this->contains($point)) {
            return [$this];
        }

        $leftRange = new self(
            $this->lower,
            $point,
            $this->lowerBound,
            ')',
            $this->getStep()
        );

        $rightRange = new self(
            $point,
            $this->upper,
            '[',
            $this->upperBound,
            $this->getStep()
        );

        return [$leftRange, $rightRange];
    }

    #[Override]
    public function clone(): self
    {
        return new self(
            $this->lower,
            $this->upper,
            $this->lowerBound,
            $this->upperBound,
            $this->getStep()
        );
    }

    /**
     * @param string $offset
     */
    #[Override]
    public function shift($offset): self
    {
        if (! is_numeric($offset)) {
            throw new InvalidArgumentException('Offset must be a valid numeric string');
        }

        $newLower = $this->lower === null ? null : bcadd($this->lower, $offset);
        $newUpper = $this->upper === null ? null : bcadd($this->upper, $offset);

        return new self(
            $newLower,
            $newUpper,
            $this->lowerBound,
            $this->upperBound,
            $this->getStep()
        );
    }

    /**
     * @param string $factor
     */
    #[Override]
    public function scale($factor): self
    {
        if (! is_numeric($factor)) {
            throw new InvalidArgumentException('Factor must be a valid numeric string');
        }

        if (bccomp($factor, '0') === 0) {
            throw new InvalidArgumentException('Scale factor cannot be zero');
        }

        $newLower = $this->lower === null ? null : bcmul($this->lower, $factor);
        $newUpper = $this->upper === null ? null : bcmul($this->upper, $factor);

        $lowerBound = $this->lowerBound;
        $upperBound = $this->upperBound;

        if (bccomp($factor, '0') < 0) {
            $tempValue = $newLower;
            $newLower = $newUpper;
            $newUpper = $tempValue;

            $lowerBound = $this->upperBound === ']' ? '[' : '(';
            $upperBound = $this->lowerBound === '[' ? ']' : ')';
        }

        return new self(
            $newLower,
            $newUpper,
            $lowerBound,
            $upperBound,
            $this->absolute(bcmul($this->getStep(), $factor))
        );
    }

    /**
     * @return numeric-string
     */
    #[Override]
    public function getStep(): string
    {
        return $this->step;
    }

    /**
     * @param numeric-string $value
     * @return numeric-string
     */
    private function absolute(string $value): string
    {
        return bccomp($value, '0') < 0 ? bcmul($value, '-1') : $value;
    }

    /**
     * @phpstan-assert numeric-string $amount
     */
    private function validateAmount(mixed $amount): void
    {
        if (! is_numeric($amount) || ! is_string($amount)) {
            throw new InvalidArgumentException('Amount must be a valid numeric string');
        }

        if (bccomp($amount, '0') < 0) {
            throw new InvalidArgumentException('Amount must be positive');
        }
    }

    /**
     * @return Generator<int, string>
     */
    private function iterateValues(): Generator
    {
        if ($this->isEmpty()) {
            return;
        }

        $lower = $this->getLowerBoundValue();
        $upper = $this->getUpperBoundValue();

        if ($lower === null) {
            return;
        }

        $current = $lower;

        while ($upper === null || bccomp($current, $upper) <= 0) {
            yield $current;

            $current = bcadd($current, $this->getStep());
        }
    }
}
