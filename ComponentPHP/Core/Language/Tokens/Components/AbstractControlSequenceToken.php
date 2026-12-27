<?php

declare(strict_types=1);

namespace Core\Language\Tokens\Components;

use Core\Language\Tokens\AbstractToken;

abstract readonly class AbstractControlSequenceToken extends AbstractToken
{
    public const string CONTROL_START = '!@(';
    public const string CONTROL_END = ')';

    /**
     * The text after which we decide that we have started parsing the control sequence
     * and not some other random text
     */
    abstract public static function getIdentifier(): string;
}
