<?php

declare(strict_types=1);

namespace Core\Components\Exceptions;

use Core\Utility\Paths\Models\Path;

class MissingFileException extends \Exception
{
    public function __construct(Path $path)
    {
        parent::__construct("Cannot find the component file '{$path->getPath()}'");
    }
}
