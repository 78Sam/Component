<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

final readonly class ComponentEndToken extends AbstractControlSequenceToken
{
    #[\Override]
    public static function getIdentifier(): string
    {
        return '!@(end|component)';
    }
}
