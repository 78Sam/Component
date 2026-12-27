<?php

declare(strict_types=1);

namespace Core\CLI;

use Core\Components\Services\ComponentService;
use Core\DependencyInjection\Container;
use Core\Internals\Templates\SchematicTemplate;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;
use Core\Tests\TestRunner;
use Core\Utility\Paths\Models\Path;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\FormattingService;
use Core\Utility\Validators\Implementations\SimpleParser;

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
        $this->loggingService = Container::getInstance()->get(LoggingService::class);
    }

    public function main(): void
    {
        if ($this->argc < 2) {
            return;
        }

        $argvParser = new SimpleParser($this->argv);
        $command = $argvParser->validate(1, $argvParser->validateString(...));

        $command = strtolower($command);
        match ($command) {
            'server' => $this->server(),
            'franken' => $this->franken(),
            'generate' => $this->generate(),
            'test' => $this->test(),
            'sam' => $this->sam(),
            default => throw new \Exception("No such command '{$command}'"),
        };
    }

    private function server(): void
    {
        exec('cd ComponentPHP/Public && php -S 0.0.0.0:8080');
    }

    private function franken(): void
    {
        $output = [];
        exec('pwd', $output);
        var_dump($output);
        exec('docker compose up');
    }

    private function generate(): void
    {
        $this->loggingService->log('Generating schematics');

        $container = Container::getInstance();

        $componentsFolderPath = new Path('App/Components'); // TODO: Should this be a config value?
        $generatedSchematicsFolderPath = new Path('App/Generated');

        // Wipe the generated directory and rebuild it
        if (PathService::isDirectory($generatedSchematicsFolderPath)) {
            rmdir($generatedSchematicsFolderPath->getPath());
        }
        PathService::createDirectoryIfNotExists($generatedSchematicsFolderPath);

        $componentsFolderDirectoryIterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $componentsFolderPath->getPath(),
                \RecursiveDirectoryIterator::SKIP_DOTS,
            ),
        );

        $componentService = $container->get(ComponentService::class);
        $schematicTemplate = $container->get(SchematicTemplate::class);

        /** @var \SplFileInfo $componentFile */
        foreach ($componentsFolderDirectoryIterator as $componentFile) {
            $componentFilePath = Path::fromSplFileInfo($componentFile);

            $this->loggingService->log("Reading component file '{$componentFilePath->getPath()}'");

            $loadedComponents = $componentService->loadFile($componentFilePath);
            if ($loadedComponents === []) {
                continue;
            }

            // Get the mirror of the component file path as a generated file path
            // e.g. App/Components/HTML/Users/user_card.html -> App/Generated/HTML/Users/user_card.html
            $relativeComponentFilePath = PathService::makeRelative($componentFilePath);
            $relativeSchematicFilePath = new Path(
                str_replace(
                    'App/Components',
                    'App/Generated',
                    $relativeComponentFilePath,
                ),
            );

            $componentFilename = $componentFilePath->getFilename(withExtension: false);
            $schematicFilename = FormattingService::underscoreToPascalCase($componentFilename) . 'Schematic.php';

            $fullSchematicFilePath = new Path(
                PathService::combineSegments(
                    $relativeSchematicFilePath->getFolder()->getPath(),
                    $schematicFilename,
                ),
                true,
            );

            $schematicComponent = $schematicTemplate->getSchematic(
                $loadedComponents,
                $componentFilePath,
                $fullSchematicFilePath,
            );

            PathService::createDirectoryIfNotExists($fullSchematicFilePath->getFolder());
            file_put_contents($fullSchematicFilePath->getPath(), $schematicComponent->render());
        }
    }

    private function test(): void
    {
        $testRunner = Container::getInstance()->get(TestRunner::class);
        $testRunner->runTestFolder('Core/Components');
    }

    private function sam(): void
    {
        foreach (LogLevel::cases() as $level) {
            $this->loggingService->log('A message from the logging service', $level);
        }
    }
}
