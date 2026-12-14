<?php

declare(strict_types=1);

namespace App\DTO\SearchQuery;

/**
 * 数値の範囲。下限・上限の値そのものも範囲に含む。null の側は制限しない。
 */
final readonly class NumericRange
{
    public function __construct(
        public ?float $min = null,
        public ?float $max = null,
    ) {
    }

    public function contains(int|float $value): bool
    {
        return ($this->min === null || $value >= $this->min)
            && ($this->max === null || $value <= $this->max);
    }
}
