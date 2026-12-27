<?php

declare(strict_types=1);

namespace Core\Components\Services;

use Core\Components\Exceptions\FileReadException;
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

// @mago-expect lint:kan-defect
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

        $fileContents = file_get_contents($path->getPath());
        if ($fileContents === false) {
            throw new FileReadException($path);
        }

        $tokens = $this->componentTokenizer->tokenize($fileContents);
        if ($tokens === []) {
            return [];
        }

        $rootNode = $this->componentParser->parse($tokens);

        /** @var array<string, ComponentInterface> $components */
        $components = [];
        foreach ($rootNode->getChildren() as $componentNode) {
            if (!$componentNode instanceof ComponentNode) {
                continue;
            }

            // Build the asset loads ahead of time so that we can just deal with leaf nodes afterwards
            foreach ($componentNode->getChildren() as $index => $childNode) {
                if (!$childNode instanceof AssetLoadNode) {
                    continue;
                }

                $assetDumpVariableName = SocketMap::buildAssetDumpVariableName($childNode->name);

                $assets = $this->assetRegistry->getWithDefault($assetDumpVariableName, []);
                $assets[] = $this->buildComponent($childNode);
                $this->assetRegistry->set($assetDumpVariableName, $assets);

                $componentNode->removeChild($index);
            }

            // Now build socket map as normal as all the asset loads have been stripped

            $components[$componentNode->name] = $this->buildComponent($componentNode);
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
            /** @var BranchNodeInterface $childNode */
            $nodes = array_merge($nodes, $this->flatten($childNode));
        }

        return $nodes;
    }

    private function buildComponent(ComponentNode|AssetLoadNode $node): ComponentInterface
    {
        $socketMap = new SocketMap();
        $assetDumpVariables = [];

        foreach ($this->flatten($node) as $leafNode) {
            if ($leafNode instanceof VariableNode) {
                $socketMap->add($leafNode->getValue(), '');

                continue;
            }

            if ($leafNode instanceof AssetDumpNode) {
                $assetDumpVariableName = SocketMap::buildAssetDumpVariableName($leafNode->getValue());
                $assetDumpVariables[] = $assetDumpVariableName;
                $socketMap->add($assetDumpVariableName, '');

                continue;
            }

            $socketMap->add(SocketMap::PLACEHOLDER_KEY, $leafNode->getValue());
        }

        return new Component(
            $node instanceof ComponentNode ? $node->name : '_asset_load',
            $socketMap,
            $assetDumpVariables,
        );
    }
}
