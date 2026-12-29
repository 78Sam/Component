<?php

declare(strict_types=1);

namespace Core\Utility\Services;

use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;

final class ClassFinderService
{
    public function __construct(
        private LoggingService $loggingService,
        private bool $recursive = true,
    ) {}

    /**
     * @template T of object
     *
     * @param string $path Path relative to the project directory
     * @param class-string<T> $parentClassString
     *
     * @return list<\ReflectionClass<T>>
     */
    public function byExtension(string $path, string $parentClassString): array
    {
        if (!file_exists($path) || !is_dir($path)) {
            $this->loggingService->log("Path '{$path}' doesn't exist", LogLevel::Warning);

            return [];
        }

        $results = [];
        $iterator = $this->getIterator($path);
        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            $classString = file_to_class_string($file);
            if ($classString === null) {
                continue;
            }

            $reflectionClass = new \ReflectionClass($classString);
            $parentClass = $reflectionClass->getParentClass();
            if ($parentClass === false) {
                continue;
            }

            if ($parentClass->name === $parentClassString) {
                $results[] = $reflectionClass;
            }
        }

        // @mago-expect analysis:invalid-return-statement (See comparison to $parentClassString above)
        return $results;
    }

    private function getIterator(string $path): \RecursiveCallbackFilterIterator|\RecursiveIteratorIterator
    {
        $directoryIterator = new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS);

        $filterIterator = new \RecursiveCallbackFilterIterator($directoryIterator, function (
            \SplFileInfo|string $file,
            string $_key,
            \RecursiveDirectoryIterator $iterator,
        ): bool {
            if ($iterator->hasChildren() && $this->recursive) {
                return true;
            }

            if (is_string($file)) {
                return str_ends_with($file, '.php');
            }

            return $file->getExtension() === 'php';
        });

        if (!$this->recursive) {
            return $filterIterator;
        }

        return new \RecursiveIteratorIterator($filterIterator);
    }
}
