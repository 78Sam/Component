<?php

declare(strict_types=1);

namespace App\Config;

use Core\Config\AbstractConfig;
use Core\Kernel;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;

final class LoggingConfig extends AbstractConfig
{
    #[\Override]
    public function onKernelBoot(Kernel $kernel): void
    {
        LoggingService::addExcludedLevel(LogLevel::Performance);
        // LoggingService::addExcludedLevel(LogLevel::Debug);
    }
}
