<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class ComponentEndToken extends AbstractControlSequenceToken
{
    public const string IDENTIFIER = '!@(end|component)';

    #[\Override]
    public static function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }
}
