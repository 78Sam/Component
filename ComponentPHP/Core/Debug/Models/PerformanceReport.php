<?php

declare(strict_types=1);

namespace Core\Debug\Models;

/**
 * @template T
 */
class PerformanceReport
{
    /**
     * @param T $returnValue
     */
    public function __construct(
        public readonly mixed $returnValue,
        public readonly PerformanceSlice $startSlice,
        public readonly PerformanceSlice $endSlice,
    ) {
    }

    /**
     * @return array{'nanoseconds': int, 'seconds': float}
     */
    public function timeTaken(int $secondsPrecision = 5): array
    {
        return $this->endSlice->since($this->startSlice, $secondsPrecision);
    }
}
