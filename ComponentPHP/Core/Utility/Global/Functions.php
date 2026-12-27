<?php

declare(strict_types=1);

use Core\Debug\DebugMetrics;
use Core\DependencyInjection\Container;
use Core\Internals\Templates\DebugTemplate;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;
use Core\Utility\Paths\Models\Path;

if (!function_exists('dump')) {
    function dump(mixed ...$values): void
    {
        $container = Container::getInstance();
        $debugTemplate = $container->get(DebugTemplate::class);

        echo $debugTemplate->getDump(DebugMetrics::getBacktrace(), ...$values)->render();
    }
}

// TODO(Sam): Below two functions should be in their own class

function folderPathToNamespace(Path $pathModel): ?string
{
    $lengthSortedPaths = array_keys(PSR4_NAMESPACES);
    usort($lengthSortedPaths, static fn(string $a, string $b): int => strlen($b) - strlen($a));

    foreach ($lengthSortedPaths as $path) {
        $namespace = PSR4_NAMESPACES[$path];
        if (str_starts_with($pathModel->getPath(), $path)) {
            $classString = str_replace('/', '\\', str_replace($path, $namespace, $pathModel->getPath()));

            return $classString;
        }
    }

    Container::getInstance()->get(LoggingService::class)->log(
        "Failed to create a representative namespace for '{$pathModel->getPath()}'",
        LogLevel::Warning,
    );

    return null;
}

/**
 * @return ?class-string
 */
function fileToClassString(\SplFileInfo $file): ?string
{
    $loggingService = Container::getInstance()->get(LoggingService::class);
    $path = Path::fromSplFileInfo($file);

    if ($file->getExtension() !== 'php') {
        $loggingService->log(
            "Failed to create a representative class-string for '{$path->getPath()}' as its not a PHP file",
            LogLevel::Warning,
        );

        return null;
    }

    $namespace = folderPathToNamespace($path->getFolder());
    if ($namespace === null) {
        $loggingService->log(
            "Failed to create a representative class-string for '{$path->getPath()}' as there is no namespace",
            LogLevel::Warning,
        );

        return null;
    }

    $classString = "{$namespace}\\{$path->getFilename()}";
    if (!class_exists($classString)) {
        $loggingService->log("The created class-string {$classString} doesn't exist", LogLevel::Warning);

        return null;
    }

    return $classString;
}
