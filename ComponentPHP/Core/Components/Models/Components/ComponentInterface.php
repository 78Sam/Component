<?php

declare(strict_types=1);

namespace Core\Components\Models\Components;

use Core\Components\Models\Sockets\SocketMap;

interface ComponentInterface
{
    /**
     * @param list<string> $assetDumpVariables
     */
    public function __construct(
        string $name,
        SocketMap $socketMap,
        array $assetDumpVariables = [],
    );

    public function __toString(): string;

    public function render(): string;

    public function fill(string $name, string|ComponentInterface $value): self;

    /**
     * @param array<string, string|ComponentInterface> $values
     */
    public function fillArray(array $values): self;

    public function fillModel(object $model): self;

    /**
     * @return list<string>
     */
    public function getAssetDumpVariables(): array;
}
