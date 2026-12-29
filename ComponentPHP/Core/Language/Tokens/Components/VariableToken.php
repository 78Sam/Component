<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class VariableToken extends AbstractControlSequenceToken
{
    #[\Override]
    public static function getIdentifier(): string
    {
        return '!@($';
    }

    /**
     * @return 'variable_name'
     */
    public static function getPatternGroupName(): string
    {
        return 'variable_name';
    }

    public static function getPattern(): string
    {
        return sprintf('/^!@\(\$(?<%s>[a-zA-Z]{1}\w*)\)$/', self::getPatternGroupName());
    }

    public function getName(): string
    {
        $matches = [];
        if (preg_match($this->getPattern(), $this->body, $matches) !== 1) {
            throw new \LogicException(
                "Pattern must match. Body is '{$this->body}', pattern is '{$this->getPattern()}'",
            );
        }

        if (!array_key_exists($this->getPatternGroupName(), $matches)) {
            throw new \LogicException("{$this->getPatternGroupName()} must not be missing");
        }

        return $matches[$this->getPatternGroupName()];
    }
}
