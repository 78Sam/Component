<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class ComponentStartToken extends AbstractControlSequenceToken
{
    /**
     * @return 'component_name'
     */
    public static function getPatternGroupName(): string
    {
        return 'component_name';
    }

    public static function getPattern(): string
    {
        $patternGroupName = static::getPatternGroupName();

        return "/^!@\(component\|(?<{$patternGroupName}>\w+)\)$/";
    }

    #[\Override]
    public static function getIdentifier(): string
    {
        return '!@(component|';
    }

    public function getName(): string
    {
        $matches = [];
        if (preg_match($this->getPattern(), $this->body, $matches) !== 1) {
            throw new \LogicException("Pattern must match");
        }

        if (!array_key_exists($this->getPatternGroupName(), $matches)) {
            throw new \LogicException("{$this->getPatternGroupName()} must not be missing");
        }

        return $matches[$this->getPatternGroupName()];
    }
}
