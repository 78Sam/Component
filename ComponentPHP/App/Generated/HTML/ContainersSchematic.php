<?php

declare(strict_types=1);

namespace App\Components\HTML\containers;

use Core\Components\Models\Schematics\AbstractSchematic;

/**
 * @see ComponentPHP/App/Components/HTML/containers.html
 */
final class ContainersSchematic extends AbstractSchematic
{
    public const string _SIMPLE_CONTAINER = 'simpleContainer';
	public const string _DIV_CONTAINER = 'divContainer';

    protected static function getRawPath(): string
    {
        return 'App/Components/HTML/containers.html';
    }
}