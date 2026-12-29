<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class AssetLoadStartToken extends AbstractControlSequenceToken
{
    #[\Override]
    public static function getIdentifier(): string
    {
        return '!@(load|';
    }

    /**
     * @return 'name'
     */
    public static function getPatternGroupName(): string
    {
        return 'name';
    }

    public static function getPattern(): string
    {
        return sprintf('/^!@\(load\|(?<%s>[a-zA-Z]{1}\w*)\)$/', self::getPatternGroupName());
    }

    // TODO(Sam): Lots of these tokens have a similar vibe, could this be pulled into AbstractControlSequenceToken?
    public function getName(): string
    {
        $matches = [];
        if (preg_match($this->getPattern(), $this->body, $matches) !== 1) {
            throw new \LogicException('Pattern must match');
        }

        if (!array_key_exists($this->getPatternGroupName(), $matches)) {
            throw new \LogicException("{$this->getPatternGroupName()} should not be missing");
        }

        return $matches[$this->getPatternGroupName()];
    }
}
