<?php

declare(strict_types=1);

namespace App\Generated\HTML;

use Core\Components\Models\Schematics\AbstractSchematic;

/**
 * @see ComponentPHP/App/Components/HTML/containers.html
 */
final class ContainersSchematic extends AbstractSchematic
{
    public const string _SIMPLE_CONTAINER = 'simple_container';
	public const string _DIV_CONTAINER = 'div_container';

    protected static function getRawPath(): string
    {
        return 'App/Components/HTML/containers.html';
    }
}
