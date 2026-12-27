<?php

declare(strict_types=1);

namespace Core\Components\Exceptions;

use Core\Utility\Paths\Models\Path;

class FileReadException extends \Exception
{
    public function __construct(Path $path)
    {
        parent::__construct("Failed to read the component file '{$path->getPath()}'");
    }
}
