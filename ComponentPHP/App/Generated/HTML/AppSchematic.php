<?php

declare(strict_types=1);

namespace App\Components\HTML\app;

use Core\Components\Models\Schematics\AbstractSchematic;

/**
 * @see ComponentPHP/App/Components/HTML/app.html
 */
final class AppSchematic extends AbstractSchematic
{
    public const string _APP = 'app';

    protected static function getRawPath(): string
    {
        return 'App/Components/HTML/app.html';
    }
}