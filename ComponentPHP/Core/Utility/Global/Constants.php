<?php

declare(strict_types=1);

use Core\Utility\Paths\Services\PathService;

if (!defined('CPHP_ROOT_DIR')) {
    /** @var string */
    define('CPHP_ROOT_DIR', PathService::normalisePath(dirname(__DIR__, levels: 3)));
}

if (!defined('PSR4_NAMESPACES')) {
    /** @var \Composer\Autoload\ClassLoader $classLoader */
    $classLoader = require PathService::combineSegments(CPHP_ROOT_DIR, 'vendor/autoload.php');
    $psr4Namespaces = [];
    foreach ($classLoader->getPrefixesPsr4() as $namespace => $paths) {
        foreach ($paths as $path) {
            $realPath = realpath($path);
            if ($realPath === false) {
                throw new \LogicException("Path should exist and be parseable: '{$path}'");
            }

            $psr4Namespaces[PathService::normalisePath($realPath)] = trim($namespace, '\\');
        }
    }
    /** @var array<string, string> */
    define('PSR4_NAMESPACES', $psr4Namespaces);
}

if (!defined('IS_FRANKEN')) {
    define('IS_FRANKEN', ($_SERVER['SERVER_SOFTWARE'] ?? null) === 'FrankenPHP');
}
