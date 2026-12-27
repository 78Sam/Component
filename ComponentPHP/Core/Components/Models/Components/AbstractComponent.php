<?php

declare(strict_types=1);

namespace Core\Components\Models\Components;

use Core\Components\Models\Sockets\SocketMap;
use Core\DependencyInjection\Sentinels\UndefinedValue;
use Core\DependencyInjection\Services\ReflectionService;

abstract readonly class AbstractComponent implements ComponentInterface
{
    /**
     * @param list<string> $assetDumpVariables
     */
    public function __construct(
        public string $name,
        public SocketMap $socketMap,
        public array $assetDumpVariables = [],
    ) {}

    public function __clone(): void
    {
        $this->socketMap = clone $this->socketMap;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->render();
    }

    #[\Override]
    public function render(): string
    {
        $renderedValue = $this->socketMap->render();
        if (str_ends_with($renderedValue, "\n")) {
            $renderedValue = substr($renderedValue, 0, -1);
        }

        return $renderedValue;
    }

    #[\Override]
    public function fill(string $name, string|ComponentInterface $value): self
    {
        $this->socketMap->fill($name, $value);

        return $this;
    }

    #[\Override]
    public function fillArray(array $values): self
    {
        foreach ($values as $name => $value) {
            $this->fill($name, $value);
        }

        return $this;
    }

    #[\Override]
    public function fillModel(object $model): self
    {
        foreach ($this->socketMap->getVariables() as $variable) {
            // @mago-ignore analysis:mixed-assignment
            $value = ReflectionService::retrieveValue($variable, $model);
            if ($value instanceof UndefinedValue) {
                // TODO(Sam): This should at least log a warning
                continue;
            }

            if (!$value instanceof ComponentInterface) {
                $value = ReflectionService::castString($value);
                if ($value === null) {
                    throw new \Exception(
                        "Cannot fill variable {$variable} from model as it cannot be converted to a string. Implement a getter instead",
                    );
                }
            }

            $this->fill($variable, $value);
        }

        return $this;
    }

    #[\Override]
    public function getAssetDumpVariables(): array
    {
        return $this->assetDumpVariables;
    }
}
