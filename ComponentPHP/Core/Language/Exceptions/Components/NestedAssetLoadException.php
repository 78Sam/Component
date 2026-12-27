<?php

declare(strict_types=1);

namespace Core\Language\Exceptions\Components;

class NestedAssetLoadException extends \Exception
{
    public function __construct()
    {
        parent::__construct('You cannot open another asset load before closing the first');
    }
}
