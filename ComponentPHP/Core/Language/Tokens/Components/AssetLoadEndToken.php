<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class AssetLoadEndToken extends AbstractControlSequenceToken
{
    public const string IDENTIFIER = '!@(end|load)';

    #[\Override]
    public static function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }
}
