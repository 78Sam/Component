<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class AssetDumpToken extends AbstractControlSequenceToken
{
    public const string IDENTIFIER = '!@(assetDump)';

    public const string PATTERN = '/^!@\(assetDump\)$/';

    #[\Override]
    public static function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }
}
