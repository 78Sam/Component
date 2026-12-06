<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class VariableToken extends AbstractControlSequenceToken
{
    public const string IDENTIFIER = '!@($';

    public const string PATTERN = '/^!@\(\$(?<variable_name>\w+)\)$/';

    #[\Override]
    public static function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getName(): string
    {
        $matches = [];
        preg_match(self::PATTERN, $this->body, $matches);

        return $matches['variable_name'];
    }
}
