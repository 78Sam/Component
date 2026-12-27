<?php

declare(strict_types=1);

namespace Core\Utility\Paths\Services;

use Core\Utility\Paths\Models\Path;

final class PathService
{
    // TODO(Sam): Test suite

    public static function getProjectDirectory(): string
    {
        return self::normalisePath(dirname(__DIR__, 4));
    }

    /**
     * Turn an absolute path into one relative to the project directory
     */
    public static function makeRelative(string|Path $path): string
    {
        $rawPath = $path instanceof Path ? $path->getPath() : self::normalisePath($path);

        return substr(self::normalisePath($rawPath), strlen(self::getProjectDirectory()) + 1);
    }

    public static function normalisePath(string $path): string
    {
        $path = preg_replace('/\/+/', '/', str_replace('\\', '/', $path));
        $startsWithSlash = $path[0] === '/';
        $path = trim($path, '/');

        return $startsWithSlash ? "/{$path}" : $path;
    }

    public static function combineSegments(string ...$segments): string
    {
        return self::normalisePath(implode('/', $segments));
    }

    public static function fromProjectDirectory(string ...$segments): string
    {
        return self::normalisePath(self::getProjectDirectory() . '/' . implode('/', $segments));
    }

    /**
     * @return list<string>
     */
    public static function splitRoute(string $route): array
    {
        return array_values(array_filter(explode('/', $route), fn(string $value): bool => $value !== ''));
    }

    public static function removeExtension(\SplFileInfo $file): string
    {
        $filename = $file->getFilename();

        return substr($filename, 0, strlen($filename) - strlen(".{$file->getExtension()}"));
    }

    public static function isDirectory(Path $path): bool
    {
        return is_dir($path->getPath());
    }

    public static function createDirectoryIfNotExists(Path $path, bool $recursive = true): void
    {
        if (self::isDirectory($path)) {
            return;
        }

        $rawPath = $path->getPath();
        $fileExists = file_exists($rawPath);
        if ($fileExists) {
            throw new \Exception("Regular file exists at location of new directory '{$rawPath}'");
        }

        mkdir($rawPath, recursive: $recursive);
    }
}
