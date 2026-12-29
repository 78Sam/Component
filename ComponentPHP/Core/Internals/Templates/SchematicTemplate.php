<?php

declare(strict_types=1);

namespace Core\Internals\Templates;

use Core\Components\Models\Components\ComponentInterface;
use Core\Components\Templates\AbstractTemplate;
use Core\Internals\Generated\SchematicSchematic;
use Core\Utility\Paths\Models\Path;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\FormattingService;

class SchematicTemplate extends AbstractTemplate
{
    #[\Override]
    protected function setup(): void
    {
        $this->loadFile(SchematicSchematic::getPath());
    }

    /**
     * @param array<string, ComponentInterface> $components
     */
    public function getSchematic(array $components, Path $componentPath, Path $schematicPath): ComponentInterface
    {
        $constants = [];
        print_r($components);
        foreach (array_keys($components) as $componentName) {
            $constants[] = $this->get(SchematicSchematic::_COMPONENT_CONSTANT, SchematicSchematic::getPath())->fill(
                'constantName',
                FormattingService::underscoreToScreamingSnakeCase($componentName),
            )->fill('name', $componentName);
        }

        $namespace = folder_path_to_namespace($schematicPath->getFolder());
        if ($namespace === null) {
            throw new \Exception("Unable to convert path '{$schematicPath}' to a namespace.");
        }

        return $this
            ->get(SchematicSchematic::_CLASS, SchematicSchematic::getPath())
            ->fill('componentConstants', $this->collect($constants, "\n\t"))
            ->fill('className', FormattingService::underscoreToPascalCase($componentPath->getFilename()))
            ->fill('path', PathService::makeRelative($componentPath->getPath()))
            ->fill('namespace', $namespace);
    }
}
