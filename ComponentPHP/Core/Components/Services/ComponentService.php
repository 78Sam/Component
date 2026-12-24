<?php

declare(strict_types=1);

namespace Core\Components\Services;

use Core\Components\Exceptions\MissingFileException;
use Core\Components\Models\Assets\AssetRegistry;
use Core\Components\Models\Components\Component;
use Core\Components\Models\Components\ComponentInterface;
use Core\Components\Models\Sockets\SocketMap;
use Core\Language\Nodes\BranchNodeInterface;
use Core\Language\Nodes\Components\AssetDumpNode;
use Core\Language\Nodes\Components\AssetLoadNode;
use Core\Language\Nodes\Components\ComponentNode;
use Core\Language\Nodes\Components\VariableNode;
use Core\Language\Nodes\LeafNodeInterface;
use Core\Language\Parsers\Components\ComponentParser;
use Core\Language\Tokenizers\Components\ComponentTokenizer;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;
use Core\Utility\Paths\Models\Path;

class ComponentService
{
    public function __construct(
        private readonly ComponentTokenizer $componentTokenizer,
        private readonly ComponentParser $componentParser,
        private readonly LoggingService $loggingService,
        private readonly AssetRegistry $assetRegistry,
    ) {}

    /**
     * @return array<string, ComponentInterface>
     */
    public function loadFile(Path $path): array
    {
        if (!file_exists($path->getPath())) {
            throw new MissingFileException($path);
        }

        $this->loggingService->log("Loading file '{$path->getPath()}'", LogLevel::Debug);

        $tokens = $this->componentTokenizer->tokenize(file_get_contents($path->getPath()));
        if ($tokens === []) {
            return [];
        }

        $rootNode = $this->componentParser->parse($tokens);

        /** @var array<string, Component> $components */
        $components = [];
        $componentNodes = $rootNode->getChildren();
        foreach ($componentNodes as $componentNode) {
            if (!$componentNode instanceof ComponentNode) {
                continue;
            }

            $socketMap = new SocketMap();
            foreach ($this->flatten($componentNode) as $leafNode) {
                if ($leafNode instanceof VariableNode) {
                    $socketMap->add($leafNode->getValue(), '');

                    continue;
                }

                if ($leafNode instanceof AssetLoadNode) {
                    $this->loggingService->log("Found asset load node '{$leafNode->getValue()}'");

                    // $path = new Path($leafNode->getValue());
                    // $this->assetRegistry->set($path->getPath(), $path);
                    $this->assetRegistry->set($leafNode->getValue(), $leafNode->getValue());

                    continue;
                }

                if ($leafNode instanceof AssetDumpNode) {
                    $assets = array_keys($this->assetRegistry->getAll()); // TODO: Relative path without Public/
                    $socketMap->add(SocketMap::PLACEHOLDER_KEY, function() use ($assets): string {
                        $assets = array_keys($this->assetRegistry->getAll());
                        $this->assetRegistry->clear();

                        return implode(
                            "\n",
                            array_map(
                                static fn(string $asset): string => "<link rel='stylesheet' href='$asset'>",
                                $assets
                            ),
                        );
                    });

                    continue;
                }

                $socketMap->add(SocketMap::PLACEHOLDER_KEY, $leafNode->getValue());
            }

            $components[$componentNode->name] = new Component($componentNode->name, $socketMap);
        }

        return $components;
    }

    /**
     * @return list<LeafNodeInterface>
     */
    private function flatten(BranchNodeInterface $node): array
    {
        $nodes = [];
        foreach ($node->getChildren() as $childNode) {
            if ($childNode instanceof LeafNodeInterface) {
                $nodes[] = $childNode;

                continue;
            }
            $nodes = array_merge($nodes, $this->flatten($childNode));
        }

        return $nodes;
    }

    /**
     * @param list<LeafNodeInterface> $leafNodes
     */
    private function buildSocketMap(array $leafNodes): SocketMap // TODO: WIP
    {
        $socketMap = new SocketMap();

        foreach ($leafNodes as $leafNode) {

            if ($leafNode instanceof VariableNode) {
                $socketMap->add($leafNode->getValue(), '');

                continue;
            }

            if ($leafNode instanceof AssetLoadNode) {
                $this->assetRegistry->set($leafNode->getValue(), $leafNode->getValue());

                continue;
            }

            if ($leafNode instanceof AssetDumpNode) {
                
            }
        }
    }
}
