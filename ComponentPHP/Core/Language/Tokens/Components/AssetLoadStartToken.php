<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class AssetLoadStartToken extends AbstractControlSequenceToken
{
    /**
     * @return 'name'
     */
    public static function getPatternGroupName(): string
    {
        return 'name';
    }

    public static function getPattern(): string
    {
        $patternGroupName = static::getPatternGroupName();

        return "/^!@\(load\|(?<{$patternGroupName}>\w+)\)$/";
    }

    #[\Override]
    public static function getIdentifier(): string
    {
        return '!@(load|';
    }

    public function getName(): string
    {
        $matches = [];
        if (preg_match($this->getPattern(), $this->body, $matches) !== 1) {
            throw new \LogicException("Pattern must match");
        }

        if (!array_key_exists($this->getPatternGroupName(), $matches)) {
            throw new \LogicException("{$this->getPatternGroupName()} should not be missing");
        }

        return $matches[$this->getPatternGroupName()];
    }
}
