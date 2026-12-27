<?php

declare(strict_types=1);

namespace Core\Logging\Enums;

use Core\Utility\Console;

enum LogLevel: string
{
    case Performance = 'performance';
    case Debug = 'debug';
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Error = 'error';

    public function getColour(): string
    {
        return match ($this) {
            self::Performance => Console::BG_COLOUR_WHITE,
            self::Debug => Console::BG_COLOUR_PURPLE,
            self::Info => Console::BG_COLOUR_BLUE,
            self::Success => Console::BG_COLOUR_GREEN,
            self::Warning => Console::BG_COLOUR_YELLOW,
            self::Error => Console::BG_COLOUR_RED,
        };
    }

    public function getShortcode(): string
    {
        return match ($this) {
            self::Performance => 'PER',
            self::Debug => 'DBG',
            self::Info => 'INF',
            self::Success => 'SUC',
            self::Warning => 'WRN',
            self::Error => 'ERR',
        };
    }
}
