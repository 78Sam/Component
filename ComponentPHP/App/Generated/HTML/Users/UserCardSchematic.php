<?php

declare(strict_types=1);

namespace App\Generated\HTML\Users;

use Core\Components\Models\Schematics\AbstractSchematic;

/**
 * @see ComponentPHP/App/Components/HTML/Users/user_card.html
 */
final class UserCardSchematic extends AbstractSchematic
{
    public const string _USER_CARD = 'user_card';

    protected static function getRawPath(): string
    {
        return 'App/Components/HTML/Users/user_card.html';
    }
}
