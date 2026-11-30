<?php

declare(strict_types=1);

use Core\Components\Services\ComponentService;
use Core\Components\Templates\SimpleTemplate;
use Core\DependencyInjection\Container;
use Core\DependencyInjection\Services\ReflectionService;
use Core\Temp\MyAttribute;
use Core\Temp\TempClass;
use Core\Utility\Paths\Models\Path;
use Core\Utility\Paths\Services\PathService;

/** @var \Composer\Autoload\ClassLoader $classLoader */
$classLoader = require_once dirname(__DIR__) . '/vendor/autoload.php';
$psr4Namespaces = [];
foreach ($classLoader->getPrefixesPsr4() as $namespace => $paths) {
    foreach ($paths as $path) {
        $psr4Namespaces[PathService::normalisePath(realpath($path))] = trim($namespace, '\\');
    }
}
/** @var array<string, string> */
define('PSR4_NAMESPACES', $psr4Namespaces);

$container = Container::getInstance();
$simpleTemplate = $container->get(SimpleTemplate::class);

$path = new Path('test.html');
$simpleTemplate->loadFile($path);

$rowValues = [
    'sam',
    'uma',
];
$rows = [];
foreach ($rowValues as $value) {
    $rows[] = $simpleTemplate->get('row', $path)->fill('value', $value);
}

$testComponent = $simpleTemplate->get('test', $path)->fill('rows', $simpleTemplate->collect($rows, "\n\t"))->fill(
    'otherValue',
    'lol',
);

file_put_contents('out.html', $testComponent->render());
