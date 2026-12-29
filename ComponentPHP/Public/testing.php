<?php

declare(strict_types=1);

use App\Generated\TestSchematic;
use Core\Components\Services\ComponentService;
use Core\Components\Templates\SimpleTemplate;
use Core\DependencyInjection\Container;
use Core\DependencyInjection\Services\ReflectionService;
use Core\Temp\MyAttribute;
use Core\Temp\TempClass;
use Core\Utility\Paths\Models\Path;
use Core\Utility\Paths\Services\PathService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$x = TestSchematic::_TEST;

// $container = Container::getInstance();
// $simpleTemplate = $container->get(SimpleTemplate::class);

// $path = new Path('App/Components/test.html');
// $simpleTemplate->loadFile($path);
// $comp = $simpleTemplate->get(TestSchematic::_TEST, TestSchematic::getPath());
// file_put_contents('test.html', $comp->fill('variable', 'sam')->render());
