<?php

declare(strict_types=1);

namespace Core\Debug;

use Core\Debug\Models\Backtrace;
use Core\Debug\Models\PerformanceReport;
use Core\Debug\Models\PerformanceSlice;

class DebugMetrics
{
    /**
     * @template T
     *
     * @param callable(): T $closure
     *
     * @return PerformanceReport<T>
     */
    public static function benchmark(callable $closure): PerformanceReport
    {
        $startSliceTime = (int) hrtime(true);
        $startSlice = self::getPerformanceSlice(sliceTime: $startSliceTime);
        $returnValue = $closure();
        $endSliceTime = (int) hrtime(true);
        $endSlice = self::getPerformanceSlice(sliceTime: $endSliceTime);

        return new PerformanceReport($returnValue, $startSlice, $endSlice);
    }

    public static function getBacktrace(int $steps = 2): Backtrace
    {
        $backtrace = debug_backtrace(limit: $steps);

        /** @var ?string $file */
        $file = $backtrace[$steps - 1]['file'] ?? null;

        /** @var ?int $line */
        $line = $backtrace[$steps - 1]['line'] ?? null;

        return new Backtrace(file: $file, line: $line);
    }

    /**
     * @param ?int $sliceTime Use if you want to pass in the captured time for the performance slice, else its taken for you
     */
    public static function getPerformanceSlice(
        string $description = 'Arbitrary performance slice',
        ?int $sliceTime = null,
    ): PerformanceSlice {
        $potentialSliceTime = (int) hrtime(true);
        if ($sliceTime === null) {
            $sliceTime = $potentialSliceTime;
        }

        return new PerformanceSlice(
            sliceTaken: $sliceTime,
            memoryUsage: memory_get_usage(true),
            peakMemoryUsage: memory_get_peak_usage(true),
            description: $description,
        );
    }

    public static function nanoToSeconds(int $nanoseconds, int $precision = 5): float
    {
        return round($nanoseconds / (10 ** 9), $precision);
    }
}
