<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class AssetLoadToken extends AbstractControlSequenceToken
{
    public const string IDENTIFIER = '!@(asset|';

    public const string PATTERN = '#^!@\(asset\|(?<path>[a-zA-Z0-9/_.]+)\)$#';

    #[\Override]
    public static function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getPath(): string
    {
        $matches = [];
        preg_match(self::PATTERN, $this->body, $matches);

        return $matches['path'];
    }
}
