<?php

declare(strict_types=1);

namespace Core\Logging\Services;

use Core\Debug\DebugMetrics;
use Core\Logging\Enums\LogLevel;
use Core\Utility\Console;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\DateTimeService;

class LoggingService
{
    /** @var list<string> */
    private static array $logs = [];

    /** @var list<LogLevel> */
    private static array $excludedLevels = [];

    private static ?string $workerId = null;

    public static function setWorkerId(string $workerId): void
    {
        self::$workerId = $workerId;
    }

    public static function addExcludedLevel(LogLevel $level): void
    {
        if (!in_array($level, self::$excludedLevels, true)) {
            self::$excludedLevels[] = $level;
        }
    }

    public function log(string $message, LogLevel $level = LogLevel::Info): void
    {
        if (in_array($level, self::$excludedLevels, true)) {
            return;
        }

        $now = DateTimeService::stringNow(microseconds: true);
        $backtrace = DebugMetrics::getBacktrace();

        $workerId = (IS_FRANKEN && self::$workerId !== null) ? self::$workerId . ' ' : '';
        $codeAndDateTime = "[{$level->getShortcode()}@{$now}]";
        $fileAndMessage = '' . PathService::makeRelative($backtrace->file) . ":{$backtrace->line} > {$message}";

        self::$logs[] = "{$workerId}{$codeAndDateTime} {$fileAndMessage}";

        file_put_contents(
            'php://stderr',
            $workerId . Console::message(
                $codeAndDateTime,
                background: $level->getColour(),
                newline: false
            ) . " {$fileAndMessage}\n",
        );
    }

    public function writeLogs(string $path): void
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }
        file_put_contents($path, implode("\n", static::$logs) . "\n", flags: FILE_APPEND);
        static::$logs = [];
    }
}
