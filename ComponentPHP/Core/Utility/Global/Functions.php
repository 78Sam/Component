<?php

declare(strict_types=1);

use Core\Debug\DebugMetrics;
use Core\DependencyInjection\Container;
use Core\Internals\Templates\DebugTemplate;
use Core\Utility\Paths\Models\Path;

if (!function_exists('dump')) {
    function dump(mixed ...$values): void
    {
        $container = Container::getInstance();
        $debugTemplate = $container->get(DebugTemplate::class);

        echo $debugTemplate->getDump(DebugMetrics::getBacktrace(), ...$values)->render();
    }
}

function pathToClassString(Path $pathModel, bool $checkClassExists = false): ?string
{
    $filePath = substr($pathModel->getPath(), 0, -5);
    foreach (PSR4_NAMESPACES as $path => $namespace) {
        if (str_contains($filePath, $path)) {
            $classString = str_replace('/', '\\', str_replace($path, $namespace, $filePath));
            if ($checkClassExists && !class_exists($classString)) {
                continue;
            }

            return $classString;
        }
    }

    return null;
}

/**
 * @return ?class-string
 */
function fileToClassString(\SplFileInfo $file): ?string
{
    if ($file->getExtension() !== 'php') {
        // throw new \Exception("Can only convert php files to class-strings, not '{$file->getRealPath()}'");
        return null;
    }

    return pathToClassString(new Path($file->getRealPath(), true), true);
}
