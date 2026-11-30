<?php

declare(strict_types=1);

namespace Core\CLI;

use Core\Components\Services\ComponentService;
use Core\DependencyInjection\Container;
use Core\Internals\Templates\SchematicTemplate;
use Core\Logging\Services\LoggingService;
use Core\Utility\Paths\Models\Path;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\FormattingService;

class CLI
{
    private readonly LoggingService $loggingService;

    /**
     * @param list<string> $argv
     */
    public function __construct(
        public int $argc,
        public array $argv,
    ) {
        $container = Container::getInstance();
        $this->loggingService = $container->get(LoggingService::class);
    }

    public function main(): void
    {
        if ($this->argc < 2) {
            return;
        }

        $command = strtolower($this->argv[1]);
        match ($command) {
            'server' => $this->server(),
            'generate' => $this->generate(),
            'test' => $this->test(),
            default => throw new \Exception("No command '{$command}'"),
        };
    }

    private function server(): void
    {
        exec('cd ComponentPHP/Public && php -S 0.0.0.0:8080');
    }

    private function generate(): void
    {
        $this->loggingService->log('Generating schematics');

        $container = Container::getInstance();

        $componentsFolderPath = new Path('App/Components');
        $directoryIterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($componentsFolderPath->getPath(), \RecursiveDirectoryIterator::SKIP_DOTS),
        );

        $componentService = $container->get(ComponentService::class);
        $schematicTemplate = $container->get(SchematicTemplate::class);

        /** @var \SplFileInfo $file */
        foreach ($directoryIterator as $file) {
            $componentFilePath = new Path($file->getPathname(), true);

            $this->loggingService->log("Reading component file '{$componentFilePath->getPath()}'");

            $loadedComponents = $componentService->loadFile($componentFilePath);
            if ($loadedComponents === []) {
                continue;
            }

            foreach (array_keys($loadedComponents) as $componentName) {
                $this->loggingService->log("Found component '{$componentName}'");
            }

            $relativeSchematicPath = str_replace(
                'App/Components',
                'App/Generated',
                PathService::makeRelative($componentFilePath->getPath()),
            );
            $filename = FormattingService::underscoreToPascalCase($componentFilePath->getFilename()) . 'Schematic';
            $fullSchematicsPath =
                dirname(PathService::fromProjectDirectory($relativeSchematicPath)) . "/{$filename}.php";

            $schematic = $schematicTemplate->getSchematic(
                $loadedComponents,
                $componentFilePath,
                new Path($fullSchematicsPath, true),
            );

            if (!is_dir(dirname($fullSchematicsPath)) && !file_exists(dirname($fullSchematicsPath))) {
                mkdir(dirname($fullSchematicsPath), recursive: true);
            }

            file_put_contents($fullSchematicsPath, $schematic->render());
        }
    }

    private function test(): void
    {
        var_dump(PSR4_NAMESPACES);
        echo folderPathToNamespace(
            new Path(
                '/home/sam/Component/ComponentPHP/App/Generated/HTML/Users/UserCardSchematic.php',
                true,
            )->getFolder(),
        );
    }
}
